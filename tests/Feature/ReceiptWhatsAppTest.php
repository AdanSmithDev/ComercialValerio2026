<?php

use App\Actions\Documents\CommercialDocuments;
use App\Actions\Documents\ReceiptWhatsAppProvider;
use App\Actions\Documents\WhatsAppProviderFailure;
use App\Actions\Sales\RegisterSale;
use App\Domain\Documents\ReceiptDeliveryStatus;
use App\Http\Clients\MetaWhatsAppProvider;
use App\Jobs\SendReceiptWhatsApp;
use App\Models\CommercialTransaction;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ReceiptWhatsAppDelivery;
use App\Models\User;
use Database\Seeders\GenericCustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function registerWhatsAppTestSale(User $operator, ?Customer $buyer): CommercialTransaction
{
    $product = Product::factory()->create(['standard_price' => '3.50']);

    return app(RegisterSale::class)->handle($operator, Str::uuid()->toString(), $buyer?->id, [
        ['product_id' => $product->id, 'variant_id' => null, 'quantity' => 1],
    ], ['Cash' => '3.50']);
}

beforeEach(function (): void {
    Http::preventStrayRequests();
    Storage::fake('local');
    Queue::fake([SendReceiptWhatsApp::class]);
    config(['services.whatsapp.provider' => 'simulated', 'services.whatsapp.allow_real_sends' => false]);
    $this->operator = User::factory()->create();
});

test('RF-031 confirma consentimiento y destinatario y encola una sola solicitud por comprobante', function (): void {
    $customer = Customer::factory()->create();
    $customer->person()->update(['phone' => '999555888']);
    $sale = registerWhatsAppTestSale($this->operator, $customer);
    $show = route('transactions.whatsapp.create', $sale);
    $send = route('transactions.whatsapp.store', $sale);

    $this->actingAs($this->operator)->get($show)->assertOk()->assertSee('999555888')->assertSeeText('Modo simulado');
    Queue::assertNothingPushed();
    $this->post($send, ['phone' => '123'])->assertSessionHasErrors(['phone', 'consent']);
    $this->post($send, ['phone' => '999 555 888', 'consent' => '1'])->assertRedirect($show);
    $this->post($send, ['phone' => '+51 999 555 888', 'consent' => '1'])->assertRedirect($show);
    $this->assertDatabaseCount('receipt_whatsapp_deliveries', 1);
    Queue::assertPushedTimes(SendReceiptWhatsApp::class, 1);

    $delivery = ReceiptWhatsAppDelivery::query()->sole();
    expect($delivery->recipient)->toBe('+51999555888')->and($delivery->requested_by)->toBe($this->operator->id);
    expect(DB::table('receipt_whatsapp_deliveries')->where('id', $delivery->id)->value('recipient'))->not->toBe($delivery->recipient);
    $this->assertDatabaseHas('receipt_whatsapp_deliveries', ['id' => $delivery->id, 'status' => ReceiptDeliveryStatus::Queued->value]);
    $this->get($show)->assertOk()->assertSeeText('•••• 5888')->assertSeeText('En cola');

    $documents = app(CommercialDocuments::class);
    $pdf = $documents->receipt($sale->id);
    $provider = Mockery::mock(ReceiptWhatsAppProvider::class);
    $provider->shouldReceive('send')->with('+51999555888', $pdf, 'comprobante-'.$sale->id.'.pdf', $delivery->id)
        ->once()->andReturn('simulated-'.$delivery->id);
    $job = new SendReceiptWhatsApp($delivery->id, $delivery->dispatch_key);
    $job->handle($documents, $provider);
    $job->handle($documents, $provider);
    expect($delivery->refresh()->status)->toBe(ReceiptDeliveryStatus::Accepted)
        ->and($delivery->attempts)->toBe(1);
    $this->get($show)->assertOk()->assertSeeText('Simulación completada');
    Http::assertNothingSent();
});

test('RF-031 bloquea al Cliente Genérico y a una venta cancelada antes del trabajo', function (): void {
    $this->seed(GenericCustomerSeeder::class);
    $genericSale = registerWhatsAppTestSale($this->operator, null);
    $sale = registerWhatsAppTestSale($this->operator, Customer::factory()->create());
    $form = ['phone' => '999555888', 'consent' => '1'];

    $this->actingAs($this->operator)->post(route('transactions.whatsapp.store', $genericSale), $form)->assertForbidden();
    $this->get(route('transactions.whatsapp.create', $genericSale))->assertForbidden();
    $this->post(route('transactions.whatsapp.store', $sale), $form)->assertRedirect();
    $delivery = ReceiptWhatsAppDelivery::query()->sole();
    $this->patch(route('sales.cancel', $sale), ['reason' => 'Prueba de comprobante en cola'])->assertRedirect();

    $provider = Mockery::mock(ReceiptWhatsAppProvider::class);
    $provider->shouldNotReceive('send');
    (new SendReceiptWhatsApp($delivery->id, $delivery->dispatch_key))->handle(app(CommercialDocuments::class), $provider);
    expect($delivery->refresh()->status)->toBe(ReceiptDeliveryStatus::Failed)
        ->and($delivery->error_code)->toBe('INELIGIBLE');
    $this->post(route('transactions.whatsapp.store', $sale), $form)->assertForbidden();
});

test('RF-031 espera ante un rechazo temporal y bloquea la repetición de un envío incierto', function (): void {
    $sale = registerWhatsAppTestSale($this->operator, Customer::factory()->create());
    $send = route('transactions.whatsapp.store', $sale);
    $form = ['phone' => '999555888', 'consent' => '1'];
    $this->actingAs($this->operator)->post($send, $form)->assertRedirect();
    $delivery = ReceiptWhatsAppDelivery::query()->sole();

    $busy = Mockery::mock(ReceiptWhatsAppProvider::class);
    $busy->shouldReceive('send')->once()->andThrow(new WhatsAppProviderFailure(WhatsAppProviderFailure::Busy));
    $job = (new SendReceiptWhatsApp($delivery->id, $delivery->dispatch_key))->withFakeQueueInteractions();
    $job->handle(app(CommercialDocuments::class), $busy);
    $job->assertReleased(30);
    expect($delivery->refresh()->status)->toBe(ReceiptDeliveryStatus::Queued);

    $unknown = Mockery::mock(ReceiptWhatsAppProvider::class);
    $unknown->shouldReceive('send')->once()->andThrow(new WhatsAppProviderFailure(WhatsAppProviderFailure::Uncertain));
    $job->handle(app(CommercialDocuments::class), $unknown);
    expect($delivery->refresh()->status)->toBe(ReceiptDeliveryStatus::Uncertain);
    $this->post($send, $form)->assertRedirect();
    Queue::assertPushedTimes(SendReceiptWhatsApp::class, 1);
    expect($sale->refresh()->status)->toBe('Completed');
});

test('RF-031 integra carga de PDF y plantilla de Meta mediante HTTP simulado', function (): void {
    config([
        'services.whatsapp.provider' => 'meta',
        'services.whatsapp.allow_real_sends' => true,
        'services.whatsapp.version' => 'v27.0',
        'services.whatsapp.phone_number_id' => '1234',
        'services.whatsapp.token' => 'fixture-only',
        'services.whatsapp.template' => 'recibo_valerio',
        'services.whatsapp.language' => 'es',
    ]);
    Http::fake([
        'https://graph.facebook.com/v27.0/1234/media' => Http::response(['id' => 'media123']),
        'https://graph.facebook.com/v27.0/1234/messages' => Http::response(['messages' => [['id' => 'wamid.simulated']]]),
    ]);

    $provider = app(ReceiptWhatsAppProvider::class);
    expect($provider)->toBeInstanceOf(MetaWhatsAppProvider::class);
    expect($provider->send('+51999555888', '%PDF-fixture', 'comprobante-1.pdf', 1))->toBe('wamid.simulated');
    Http::assertSentCount(2);
    Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/media')
        && $request->hasHeader('Authorization', 'Bearer fixture-only')
        && str_contains($request->body(), '%PDF-fixture'));
    Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/messages')
        && $request['to'] === '51999555888'
        && $request['template']['components'][0]['parameters'][0]['document']['id'] === 'media123');
});

test('RF-031 la configuración simulada y el bloqueo de Meta mantienen los envíos reales desactivados', function (): void {
    config(['services.whatsapp.provider' => 'meta']);
    expect(fn () => app(ReceiptWhatsAppProvider::class)->send('+51999555888', '%PDF-fixture', 'comprobante-1.pdf', 1))
        ->toThrow(WhatsAppProviderFailure::class, WhatsAppProviderFailure::Disabled);
    Http::assertNothingSent();
});

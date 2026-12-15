<?php

namespace App\Actions\Documents;

use App\Domain\Documents\ReceiptDeliveryStatus;
use App\Jobs\SendReceiptWhatsApp;
use App\Models\CommercialTransaction;
use App\Models\ReceiptWhatsAppDelivery;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class QueueReceiptWhatsApp
{
    public function __construct(private readonly ReceiptWhatsAppProvider $sender) {}

    /** RF-031 / CU-32 / BR-037. */
    public function handle(CommercialTransaction $transaction, User $actor, string $recipient): ReceiptWhatsAppDelivery
    {
        Gate::forUser($actor)->authorize('access-sales');
        $provider = Config::string('services.whatsapp.provider');
        abort_unless(in_array($provider, ['simulated', 'meta'], true) && $this->sender->available(), 503);

        return DB::transaction(static function () use ($transaction, $actor, $recipient, $provider): ReceiptWhatsAppDelivery {
            $current = CommercialTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            abort_unless($current->canSendReceiptViaWhatsApp(), 403);

            $recipientKey = hash_hmac('sha256', $recipient, Config::string('app.key'));
            $delivery = ReceiptWhatsAppDelivery::query()->lockForUpdate()->firstOrNew([
                'transaction_id' => $current->id,
                'provider' => $provider,
                'recipient_key' => $recipientKey,
            ]);

            if ($delivery->exists && $delivery->status !== ReceiptDeliveryStatus::Failed
                && ! ($delivery->status === ReceiptDeliveryStatus::Queued && $delivery->updated_at?->lt(now()->subMinutes(5)))) {
                return $delivery;
            }

            $delivery->fill([
                'recipient' => $recipient,
                'requested_by' => $actor->id,
                'consented_at' => now(),
                'status' => ReceiptDeliveryStatus::Queued,
                'dispatch_key' => Str::uuid()->toString(),
                'error_code' => null,
            ])->save();

            $id = $delivery->id;
            $dispatchKey = $delivery->dispatch_key;
            DB::afterCommit(static function () use ($id, $dispatchKey): void {
                try {
                    SendReceiptWhatsApp::dispatch($id, $dispatchKey)->onConnection('database')->onQueue('whatsapp');
                } catch (Throwable) {
                    ReceiptWhatsAppDelivery::query()->whereKey($id)->where('status', ReceiptDeliveryStatus::Queued->value)
                        ->where('dispatch_key', $dispatchKey)
                        ->update(['status' => ReceiptDeliveryStatus::Failed->value, 'error_code' => 'QUEUE_UNAVAILABLE']);
                    Log::warning('No se pudo despachar la solicitud de WhatsApp.', ['delivery_id' => $id]);
                }
            });

            return $delivery;
        }, 3);
    }
}

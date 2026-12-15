<?php

namespace App\Jobs;

use App\Actions\Documents\CommercialDocuments;
use App\Actions\Documents\ReceiptWhatsAppProvider;
use App\Actions\Documents\WhatsAppProviderFailure;
use App\Domain\Documents\ReceiptDeliveryStatus;
use App\Models\CommercialTransaction;
use App\Models\ReceiptWhatsAppDelivery;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendReceiptWhatsApp implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 45;

    public function __construct(public readonly int $deliveryId, public readonly string $dispatchKey) {}

    public function handle(CommercialDocuments $documents, ReceiptWhatsAppProvider $provider): void
    {
        $claimed = $this->dispatchQuery()
            ->where('status', ReceiptDeliveryStatus::Queued->value)
            ->update(['status' => ReceiptDeliveryStatus::Sending->value, 'attempts' => DB::raw('attempts + 1')]);

        if ($claimed !== 1) {
            $this->dispatchQuery()
                ->where('status', ReceiptDeliveryStatus::Sending->value)->where('updated_at', '<', now()->subSeconds(75))
                ->update(['status' => ReceiptDeliveryStatus::Uncertain->value, 'error_code' => WhatsAppProviderFailure::Uncertain]);

            return;
        }

        $delivery = ReceiptWhatsAppDelivery::query()->findOrFail($this->deliveryId);
        $actor = User::query()->find($delivery->requested_by);
        $transaction = CommercialTransaction::query()->findOrFail($delivery->transaction_id);

        if ($actor === null || ! Gate::forUser($actor)->allows('access-sales') || ! $transaction->canSendReceiptViaWhatsApp()) {
            $this->finish(ReceiptDeliveryStatus::Failed, 'INELIGIBLE');

            return;
        }

        if ($delivery->provider !== Config::string('services.whatsapp.provider')) {
            $this->finish(ReceiptDeliveryStatus::Failed, WhatsAppProviderFailure::Disabled);

            return;
        }

        try {
            $pdf = $documents->receipt($delivery->transaction_id);
        } catch (Throwable) {
            $this->finish(ReceiptDeliveryStatus::Failed, 'DOCUMENT_UNAVAILABLE');
            Log::warning('Comprobante no disponible para WhatsApp.', ['delivery_id' => $this->deliveryId]);

            return;
        }

        try {
            $messageId = $provider->send($delivery->recipient, $pdf, "comprobante-{$delivery->transaction_id}.pdf", $this->deliveryId);
        } catch (WhatsAppProviderFailure $failure) {
            $this->handleProviderFailure($failure);

            return;
        } catch (Throwable) {
            $this->finish(ReceiptDeliveryStatus::Uncertain, WhatsAppProviderFailure::Uncertain);
            Log::warning('Resultado de WhatsApp indeterminado.', ['delivery_id' => $this->deliveryId]);

            return;
        }

        $this->finish(ReceiptDeliveryStatus::Accepted, null, $messageId);
    }

    public function failed(?Throwable $exception): void
    {
        $this->finish(ReceiptDeliveryStatus::Uncertain, WhatsAppProviderFailure::Uncertain);
        $this->dispatchQuery()->where('status', ReceiptDeliveryStatus::Queued->value)
            ->update(['status' => ReceiptDeliveryStatus::Failed->value, 'error_code' => 'QUEUE_UNAVAILABLE']);
    }

    private function handleProviderFailure(WhatsAppProviderFailure $failure): void
    {
        $error = $failure->getMessage();
        if ($error === WhatsAppProviderFailure::Busy && $this->attempts() < $this->tries) {
            $this->finish(ReceiptDeliveryStatus::Queued, $error);
            $this->release(30 * $this->attempts());

            return;
        }

        $this->finish($error === WhatsAppProviderFailure::Uncertain ? ReceiptDeliveryStatus::Uncertain : ReceiptDeliveryStatus::Failed, $error);
    }

    private function finish(ReceiptDeliveryStatus $status, ?string $error, ?string $messageId = null): void
    {
        $this->dispatchQuery()->where('status', ReceiptDeliveryStatus::Sending->value)
            ->update([
                'status' => $status->value,
                'error_code' => $error,
                'provider_message_id' => $messageId,
                'accepted_at' => $status === ReceiptDeliveryStatus::Accepted ? now() : null,
            ]);
    }

    /** @return Builder<ReceiptWhatsAppDelivery> */
    private function dispatchQuery(): Builder
    {
        return ReceiptWhatsAppDelivery::query()->whereKey($this->deliveryId)->where('dispatch_key', $this->dispatchKey);
    }
}

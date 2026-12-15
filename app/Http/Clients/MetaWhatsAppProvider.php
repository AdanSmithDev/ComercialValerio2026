<?php

namespace App\Http\Clients;

use App\Actions\Documents\ReceiptWhatsAppProvider;
use App\Actions\Documents\WhatsAppProviderFailure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

class MetaWhatsAppProvider implements ReceiptWhatsAppProvider
{
    public function available(): bool
    {
        return Config::boolean('services.whatsapp.allow_real_sends')
            && preg_match('/^v[1-9][0-9]?\.0$/D', Config::string('services.whatsapp.version')) === 1
            && ctype_digit(Config::string('services.whatsapp.phone_number_id'))
            && Config::string('services.whatsapp.token') !== ''
            && Config::string('services.whatsapp.template') !== ''
            && Config::string('services.whatsapp.language') !== '';
    }

    public function send(string $recipient, string $pdf, string $filename, int $deliveryId): string
    {
        if (! $this->available()) {
            throw new WhatsAppProviderFailure(WhatsAppProviderFailure::Disabled);
        }

        $prefix = Config::string('services.whatsapp.version').'/'.Config::string('services.whatsapp.phone_number_id');
        $client = Http::baseUrl('https://graph.facebook.com/'.$prefix)
            ->connectTimeout(4)->timeout(15)->withoutRedirecting()
            ->acceptJson()->withToken(Config::string('services.whatsapp.token'));

        $mediaId = $this->upload(clone $client, $pdf, $filename);

        try {
            $response = $client->post('messages', [
                'messaging_product' => 'whatsapp',
                'to' => substr($recipient, 1),
                'type' => 'template',
                'biz_opaque_callback_data' => 'valerio-receipt-'.$deliveryId,
                'template' => [
                    'name' => Config::string('services.whatsapp.template'),
                    'language' => ['code' => Config::string('services.whatsapp.language')],
                    'components' => [[
                        'type' => 'header',
                        'parameters' => [[
                            'type' => 'document',
                            'document' => ['id' => $mediaId, 'filename' => $filename],
                        ]],
                    ]],
                ],
            ]);
        } catch (ConnectionException) {
            throw new WhatsAppProviderFailure(WhatsAppProviderFailure::Uncertain);
        }

        $messageId = $response->json('messages.0.id');
        if ($response->successful() && is_string($messageId) && $messageId !== '' && strlen($messageId) <= 255) {
            return $messageId;
        }

        throw new WhatsAppProviderFailure($response->clientError() && $response->status() !== 408
            ? $this->confirmedFailure($response)
            : WhatsAppProviderFailure::Uncertain);
    }

    private function upload(PendingRequest $client, string $pdf, string $filename): string
    {
        try {
            $response = $client->attach('file', $pdf, $filename, ['Content-Type' => 'application/pdf'])
                ->post('media', ['messaging_product' => 'whatsapp', 'type' => 'application/pdf']);
        } catch (ConnectionException) {
            throw new WhatsAppProviderFailure(WhatsAppProviderFailure::Busy);
        }

        $mediaId = $response->json('id');
        if (! $response->successful() || ! is_string($mediaId) || $mediaId === '') {
            throw new WhatsAppProviderFailure($this->confirmedFailure($response));
        }

        return $mediaId;
    }

    private function confirmedFailure(Response $response): string
    {
        return $response->status() === 429 || $response->serverError()
            ? WhatsAppProviderFailure::Busy
            : WhatsAppProviderFailure::Rejected;
    }
}

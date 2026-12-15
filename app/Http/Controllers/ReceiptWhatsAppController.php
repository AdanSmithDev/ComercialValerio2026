<?php

namespace App\Http\Controllers;

use App\Actions\Documents\QueueReceiptWhatsApp;
use App\Http\Requests\SendReceiptWhatsAppRequest;
use App\Models\CommercialTransaction;
use App\Models\ReceiptWhatsAppDelivery;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;

class ReceiptWhatsAppController extends Controller
{
    public function create(CommercialTransaction $transaction): View
    {
        abort_unless($transaction->canSendReceiptViaWhatsApp(), 403);
        $transaction->loadMissing('customer.person');

        return view('documents.whatsapp', [
            'transaction' => $transaction,
            'registeredPhone' => $transaction->customer?->person?->phone,
            'simulated' => Config::string('services.whatsapp.provider') === 'simulated',
            'deliveries' => ReceiptWhatsAppDelivery::query()->where('transaction_id', $transaction->id)->latest('id')->limit(15)->get(),
        ]);
    }

    /** RF-031 / CU-32 / BR-037. */
    public function store(SendReceiptWhatsAppRequest $request, CommercialTransaction $transaction, QueueReceiptWhatsApp $queue): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $delivery = $queue->handle($transaction, $actor, $request->string('phone')->toString());

        return redirect()->route('transactions.whatsapp.create', $transaction)
            ->with('status', $delivery->refresh()->feedback());
    }
}

<?php

namespace App\Actions\Documents;

use App\Actions\Inventory\InventoryTimestamp;
use App\Models\CommercialTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CommercialDocuments
{
    public function __construct(private readonly PrintPdf $pdf) {}

    /** RF-031, RF-040 / CU-32, CU-33. */
    public function receipt(int $id): string
    {
        return DB::transaction(function () use ($id): string {
            $transaction = CommercialTransaction::query()->lockForUpdate()->findOrFail($id);
            abort_unless(in_array($transaction->status, ['Completed', 'Delivered'], true), 404);
            $stored = $this->read('transaction_documents', 'transaction_id', $id);
            if ($stored !== null) {
                return $stored;
            }

            $number = $transaction->type === 'Sale' ? 'Venta' : 'Pedido';
            $lines = [
                "$number #$id · ".$transaction->statusLabel(),
                "Cliente: $transaction->customer_name · DNI $transaction->customer_document",
                'Fecha de confirmación: '.$transaction->finalized_at.' UTC',
                'Empleado: '.$transaction->employee()->firstOrFail()->name,
                '',
                'Productos',
                ...$this->itemLines('transaction_items', 'transaction_id', $id),
                '',
                "Subtotal S/ $transaction->gross_amount",
                'Vale de gas S/ '.$this->text($transaction->discount_amount),
                'Reparto S/ '.$this->text($transaction->charge_amount),
                "Total S/ $transaction->net_amount",
                '',
                'Pagos',
            ];

            $payments = DB::table('transaction_payments')->join('payment_methods', 'payment_methods.id', '=', 'payment_method_id')
                ->where('transaction_id', $id)->orderBy('payment_method_id')->get(['name', 'amount']);
            foreach ($payments as $payment) {
                $lines[] = $this->text($payment->name).' · S/ '.$this->text($payment->amount);
            }

            $lines[] = '';
            $lines[] = 'Documento informativo.';

            return $this->store('transaction_documents', 'transaction_id', $id, 'comprobante', $this->pdf->render("Comprobante #$id", $lines));
        }, 3);
    }

    /** RF-041 / CU-39. */
    public function purchaseOrder(int $id, int $revision): string
    {
        return DB::transaction(function () use ($id, $revision): string {
            abort_if(DB::table('orders')->where('transaction_id', $id)->lockForUpdate()->first() === null, 404);
            $order = DB::table('purchase_orders')->where('order_id', $id)->where('version', $revision)->first();
            abort_if($order === null, 404);
            $rowId = $order->id;
            if (! is_int($rowId)) {
                throw new RuntimeException('La revisión de la orden no tiene un identificador válido.');
            }

            $stored = $this->read('purchase_order_documents', 'purchase_order_id', $rowId);
            if ($stored !== null) {
                return $stored;
            }

            $lines = [
                'Cliente: '.$this->text($order->customer_name).' · DNI '.$this->text($order->customer_document),
                'Modalidad: '.($order->order_type === 'Special' ? 'Especial' : 'A domicilio'),
                'Dirección: '.$this->text($order->delivery_address),
                'Fecha: '.$this->text($order->generated_at).' UTC',
                'Observación: '.$this->text($order->notes),
                '',
                'Productos',
                ...$this->itemLines('purchase_order_items', 'purchase_order_id', $rowId),
                '',
                'Subtotal S/ '.$this->text($order->gross_amount),
                'Vale de gas S/ '.$this->text($order->discount_amount),
                'Reparto S/ '.$this->text($order->charge_amount),
                'Total S/ '.$this->text($order->net_amount),
            ];

            return $this->store('purchase_order_documents', 'purchase_order_id', $rowId, 'orden', $this->pdf->render("Orden #$id · versión $revision", $lines));
        }, 3);
    }

    /** @return list<string> */
    private function itemLines(string $table, string $foreign, int $id): array
    {
        $lines = [];
        $items = DB::table($table)->where($foreign, $id)->orderBy('line_number')->get();
        foreach ($items as $item) {
            $variant = $item->variant_label === null ? '' : ' · '.$this->text($item->variant_label);
            $lines[] = $this->text($item->line_number).'. '.$this->text($item->product_name).$variant;
            $lines[] = '   '.$this->text($item->quantity).' × S/ '.$this->text($item->unit_price).' = S/ '.$this->text($item->subtotal);
        }

        return $lines;
    }

    private function read(string $table, string $foreign, int $id): ?string
    {
        $document = DB::table($table)->where($foreign, $id)->where('status', 'Available')->first();
        if ($document === null) {
            return null;
        }

        $bytes = Storage::disk('local')->get($this->text($document->path));
        abort_unless(is_string($bytes) && hash_equals($this->text($document->sha256), hash('sha256', $bytes)), 503);

        return $bytes;
    }

    private function store(string $table, string $foreign, int $id, string $name, string $bytes): string
    {
        $hash = hash('sha256', $bytes);
        $path = "commercial-documents/$name-$id-$hash.pdf";
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException('No fue posible guardar el PDF en el almacenamiento privado.');
        }

        $time = InventoryTimestamp::format(now('UTC'));
        $query = DB::table($table)->where($foreign, $id);
        $metadata = [
            'status' => 'Available', 'disk' => 'local', 'path' => $path, 'sha256' => $hash, 'bytes' => strlen($bytes),
            'generated_at' => $time, 'updated_at' => $time,
        ];
        if ($query->exists()) {
            $query->update($metadata);
        } else {
            DB::table($table)->insert([$foreign => $id, 'created_at' => $time, ...$metadata]);
        }

        return $bytes;
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}

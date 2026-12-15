<?php

namespace App\Actions\Orders;

use App\Actions\Commerce\CommercialStock;
use App\Jobs\GenerateCommercialDocument;
use App\Models\CommercialTransaction;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** @phpstan-import-type Item from CommercialStock */
class RecordPurchaseOrder
{
    /** @param list<Item> $items */
    public function handle(CommercialTransaction $order, array $items, string $type, ?string $address, bool $voucher, string $time): void
    {
        $latest = DB::table('purchase_orders')->where('order_id', $order->id)->max('version');
        $version = is_numeric($latest) ? (int) $latest + 1 : 1;
        $id = DB::table('purchase_orders')->insertGetId([
            'order_id' => $order->id, 'customer_id' => $order->customer_id, 'version' => $version,
            'customer_name' => $order->customer_name, 'customer_document' => $order->customer_document,
            'order_type' => $type, 'delivery_address' => $address, 'uses_gas_voucher' => $voucher, 'notes' => $order->notes,
            'gross_amount' => $order->gross_amount, 'discount_amount' => $order->discount_amount,
            'charge_amount' => $order->charge_amount, 'net_amount' => $order->net_amount, 'generated_at' => $time,
        ]);

        DB::table('purchase_order_items')->insert(array_map(static fn (array $item): array => [
            'purchase_order_id' => $id,
            ...Arr::except($item, ['product_id', 'product_type', 'category_name', 'product_size_id', 'product_presentation_id']),
        ], $items));
        DB::table('purchase_order_documents')->insert(['purchase_order_id' => $id, 'created_at' => $time, 'updated_at' => $time]);
        GenerateCommercialDocument::schedule($order->id, $version);
    }
}

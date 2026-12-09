<?php

use Database\Migrations\AppendOnly;
use Database\Migrations\RowChecks;
use Illuminate\Database\Migrations\Migration;

require_once __DIR__.'/support/AppendOnly.php';
require_once __DIR__.'/support/RowChecks.php';

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->constraints() as $table => $checks) {
            foreach ($checks as $name => $condition) {
                RowChecks::add($table, $name, $condition);
            }
        }

        AppendOnly::add('purchase_orders', ['order_id', 'version']);
        AppendOnly::add('purchase_order_items', ['purchase_order_id', 'line_number']);
    }

    public function down(): void
    {
        AppendOnly::drop('purchase_order_items');
        AppendOnly::drop('purchase_orders');

        foreach ($this->constraints() as $table => $checks) {
            foreach (array_keys($checks) as $name) {
                RowChecks::drop($table, $name);
            }
        }
    }

    /** @return array<string, array<string, string>> */
    private function constraints(): array
    {
        $totals = <<<'SQL'
            gross_amount >= 0 AND discount_amount >= 0 AND discount_amount <= gross_amount
            AND charge_amount >= 0 AND net_amount >= 0
            AND gross_amount = ROUND(gross_amount, 2) AND discount_amount = ROUND(discount_amount, 2)
            AND charge_amount = ROUND(charge_amount, 2) AND net_amount = ROUND(net_amount, 2)
            AND ROUND(net_amount - gross_amount + discount_amount - charge_amount, 2) = 0
            SQL;

        $lineAmounts = <<<'SQL'
            line_number > 0 AND line_number = CAST(line_number AS BIGINT)
            AND quantity > 0 AND quantity = CAST(quantity AS BIGINT)
            AND base_quantity > 0 AND base_quantity = ROUND(base_quantity, 4)
            AND unit_price >= 0 AND unit_price = ROUND(unit_price, 2)
            AND subtotal >= 0 AND subtotal = ROUND(subtotal, 2)
            AND ROUND(subtotal - quantity * unit_price, 2) = 0
            AND (
                (presentation_quantity IS NULL AND base_quantity = quantity)
                OR (
                    presentation_quantity IS NOT NULL AND presentation_quantity > 0
                    AND presentation_quantity = ROUND(presentation_quantity, 4)
                    AND ROUND(base_quantity - quantity * presentation_quantity, 4) = 0
                )
            )
            SQL;

        $generation = <<<'SQL'
            (
                status = 'Available' AND disk IS NOT NULL AND path IS NOT NULL AND sha256 IS NOT NULL
                AND bytes IS NOT NULL AND bytes > 0 AND generated_at IS NOT NULL
            ) OR (
                status IN ('Pending', 'Processing', 'Failed') AND disk IS NULL AND path IS NULL
                AND sha256 IS NULL AND bytes IS NULL AND generated_at IS NULL
            )
            SQL;

        return [
            'transactions' => [
                'transactions_status_chk' => <<<'SQL'
                    (
                        type = 'Sale' AND status IN ('Completed', 'Cancelled') AND finalized_at IS NOT NULL
                    ) OR (
                        type = 'Order' AND (
                            (status = 'Delivered' AND finalized_at IS NOT NULL)
                            OR (status IN ('InProgress', 'Cancelled') AND finalized_at IS NULL)
                        )
                    )
                    SQL,
                'transactions_amount_chk' => $totals.' AND tax_amount = 0',
                'transactions_cancel_chk' => <<<'SQL'
                    (
                        status = 'Cancelled' AND cancelled_at IS NOT NULL AND cancelled_by IS NOT NULL
                        AND cancellation_reason IS NOT NULL AND LTRIM(RTRIM(cancellation_reason)) <> ''
                    ) OR (
                        status <> 'Cancelled' AND cancelled_at IS NULL AND cancelled_by IS NULL
                        AND cancellation_reason IS NULL
                    )
                    SQL,
                'transactions_time_chk' => <<<'SQL'
                    (finalized_at IS NULL OR finalized_at >= occurred_at)
                    AND (cancelled_at IS NULL OR cancelled_at >= occurred_at)
                    AND (cancelled_at IS NULL OR finalized_at IS NULL OR cancelled_at >= finalized_at)
                    SQL,
                'transactions_version_chk' => 'lock_version >= 0 AND lock_version = CAST(lock_version AS BIGINT)',
            ],
            'sales' => [
                'sales_type_chk' => "transaction_type = 'Sale'",
            ],
            'orders' => [
                'orders_type_chk' => <<<'SQL'
                    transaction_type = 'Order' AND (
                        (type = 'Delivery' AND delivery_address IS NOT NULL AND LTRIM(RTRIM(delivery_address)) <> '')
                        OR (type = 'Special' AND CAST(uses_gas_voucher AS INTEGER) = 0)
                    )
                    SQL,
            ],
            'transaction_items' => [
                'transaction_items_amount_chk' => $lineAmounts,
                'transaction_items_variant_chk' => <<<'SQL'
                    (
                        product_type = 'Fixed' AND product_size_id IS NULL AND product_presentation_id IS NULL
                        AND presentation_quantity IS NULL AND variant_label IS NULL
                    ) OR (
                        product_type = 'Clothing' AND product_size_id IS NOT NULL AND product_presentation_id IS NULL
                        AND presentation_quantity IS NULL AND variant_label IS NOT NULL
                    ) OR (
                        product_type = 'Fractional' AND product_size_id IS NULL AND product_presentation_id IS NOT NULL
                        AND presentation_quantity IS NOT NULL AND variant_label IS NOT NULL
                    )
                    SQL,
            ],
            'payment_methods' => [
                'payment_methods_category_chk' => "category IN ('Cash', 'Digital')",
            ],
            'transaction_payments' => [
                'transaction_payments_amount_chk' => 'amount > 0 AND amount = ROUND(amount, 2)',
            ],
            'purchase_orders' => [
                'purchase_orders_type_chk' => <<<'SQL'
                    (
                        order_type = 'Delivery' AND delivery_address IS NOT NULL AND LTRIM(RTRIM(delivery_address)) <> ''
                    ) OR (
                        order_type = 'Special' AND CAST(uses_gas_voucher AS INTEGER) = 0
                        AND discount_amount = 0 AND charge_amount = 0
                    )
                    SQL,
                'purchase_orders_amount_chk' => $totals,
                'purchase_orders_version_chk' => 'version > 0 AND version = CAST(version AS BIGINT)',
            ],
            'purchase_order_items' => [
                'purchase_order_items_amount_chk' => $lineAmounts,
            ],
            'transaction_documents' => [
                'transaction_documents_type_chk' => "type = 'Receipt'",
                'transaction_documents_generation_chk' => $generation,
            ],
            'purchase_order_documents' => [
                'purchase_order_documents_generation_chk' => $generation,
            ],
            'reports' => [
                'reports_type_chk' => "type IN ('Daily', 'Monthly', 'Rotation')",
                'reports_range_chk' => "starts_on <= ends_on AND (type <> 'Daily' OR starts_on = ends_on)",
                'reports_generation_chk' => $generation,
            ],
        ];
    }
};

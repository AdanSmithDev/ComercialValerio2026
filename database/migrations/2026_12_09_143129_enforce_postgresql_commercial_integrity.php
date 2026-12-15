<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** RF-030, RF-033–038, RF-040 / BR-028–036. */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->numericColumns() as $table => $columns) {
            $condition = implode(' AND ', array_map(
                static fn (string $column): string => "$column <> 'NaN'::numeric",
                $columns,
            ));
            DB::statement("ALTER TABLE public.$table ADD CONSTRAINT {$table}_finite_numeric CHECK ($condition)");
        }

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION public.assert_commercial_transaction(target_id bigint)
            RETURNS void LANGUAGE plpgsql SET search_path = pg_catalog, public, pg_temp AS $$
            DECLARE
                tx public.transactions%ROWTYPE;
                order_details public.orders%ROWTYPE;
                line_count bigint;
                line_total numeric;
                payment_count bigint;
                payment_total numeric;
            BEGIN
                SELECT * INTO tx FROM public.transactions WHERE id = target_id;
                IF NOT FOUND THEN
                    RETURN;
                END IF;

                IF tx.type = 'Sale' THEN
                    IF NOT EXISTS (SELECT FROM public.sales WHERE transaction_id = target_id) THEN
                        RAISE EXCEPTION 'La transacción % requiere su registro de venta', target_id USING ERRCODE = '23514';
                    END IF;
                ELSE
                    SELECT * INTO order_details FROM public.orders WHERE transaction_id = target_id;
                    IF NOT FOUND THEN
                        RAISE EXCEPTION 'La transacción % requiere su registro de pedido', target_id USING ERRCODE = '23514';
                    END IF;
                    IF EXISTS (SELECT FROM public.customers WHERE id = tx.customer_id AND is_generic) THEN
                        RAISE EXCEPTION 'El pedido % requiere un cliente identificado', target_id USING ERRCODE = '23514';
                    END IF;
                    IF (tx.status = 'Delivered') <> (order_details.delivered_by IS NOT NULL) THEN
                        RAISE EXCEPTION 'El pedido % debe identificar al repartidor al entregarse', target_id USING ERRCODE = '23514';
                    END IF;
                    IF (order_details.type = 'Special' AND tx.charge_amount <> 0)
                        OR (NOT order_details.uses_gas_voucher AND tx.discount_amount <> 0) THEN
                        RAISE EXCEPTION 'El pedido % tiene cargos o descuentos incompatibles', target_id USING ERRCODE = '23514';
                    END IF;
                END IF;

                SELECT count(*), sum(subtotal) INTO line_count, line_total
                FROM public.transaction_items WHERE transaction_id = target_id;
                IF line_count = 0 OR line_total <> tx.gross_amount THEN
                    RAISE EXCEPTION 'El detalle de la transacción % debe cuadrar con el bruto', target_id USING ERRCODE = '23514';
                END IF;

                SELECT count(*), sum(amount) INTO payment_count, payment_total
                FROM public.transaction_payments WHERE transaction_id = target_id;
                IF tx.finalized_at IS NOT NULL THEN
                    IF payment_count = 0 OR payment_total <> tx.net_amount THEN
                        RAISE EXCEPTION 'Los pagos de la transacción % deben cuadrar con el neto', target_id USING ERRCODE = '23514';
                    END IF;
                ELSIF payment_count <> 0 THEN
                    RAISE EXCEPTION 'El pedido % solo admite pagos al entregarse', target_id USING ERRCODE = '23514';
                END IF;
            END;
            $$;

            CREATE FUNCTION public.check_commercial_transaction()
            RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, public, pg_temp AS $$
            DECLARE
                old_id bigint;
                new_id bigint;
                target_id bigint;
            BEGIN
                IF TG_TABLE_NAME = 'transactions' THEN
                    PERFORM public.assert_commercial_transaction(NEW.id);
                    RETURN NULL;
                END IF;

                IF TG_OP <> 'INSERT' THEN old_id := OLD.transaction_id; END IF;
                IF TG_OP <> 'DELETE' THEN new_id := NEW.transaction_id; END IF;

                FOR target_id IN
                    SELECT DISTINCT id FROM unnest(ARRAY[old_id, new_id]) AS affected(id) WHERE id IS NOT NULL ORDER BY id
                LOOP
                    -- Serializa cambios del mismo agregado, también con instantáneas de Repeatable Read.
                    UPDATE public.transactions SET lock_version = lock_version WHERE id = target_id;
                    PERFORM public.assert_commercial_transaction(target_id);
                END LOOP;
                RETURN NULL;
            END;
            $$;

            CREATE FUNCTION public.check_commercial_status_change()
            RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, public, pg_temp AS $$
            BEGIN
                IF NOT (
                    (OLD.type = 'Sale' AND OLD.status = 'Completed' AND NEW.status = 'Cancelled')
                    OR (OLD.type = 'Order' AND OLD.status = 'InProgress' AND NEW.status IN ('Delivered', 'Cancelled'))
                ) THEN
                    RAISE EXCEPTION 'Transición de estado no válida para la transacción %', OLD.id USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE FUNCTION public.check_receipt_transaction()
            RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, public, pg_temp AS $$
            BEGIN
                PERFORM 1 FROM public.transactions WHERE id = NEW.transaction_id
                    AND status IN ('Completed', 'Delivered') FOR NO KEY UPDATE;
                IF NOT FOUND THEN
                    RAISE EXCEPTION 'El comprobante requiere una venta completada o un pedido entregado' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE CONSTRAINT TRIGGER commercial_integrity
                AFTER INSERT OR UPDATE OF type, status, customer_id, gross_amount, net_amount, charge_amount,
                    discount_amount, finalized_at ON public.transactions
                DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION public.check_commercial_transaction();

            CREATE TRIGGER commercial_status_transition BEFORE UPDATE OF status ON public.transactions
                FOR EACH ROW WHEN (OLD.status <> NEW.status) EXECUTE FUNCTION public.check_commercial_status_change();

            CREATE TRIGGER receipt_requires_completed_transaction
                BEFORE INSERT OR UPDATE OF transaction_id ON public.transaction_documents
                FOR EACH ROW EXECUTE FUNCTION public.check_receipt_transaction();
            SQL);

        foreach ($this->details() as $table) {
            DB::unprepared(
                "CREATE CONSTRAINT TRIGGER commercial_integrity AFTER INSERT OR UPDATE OR DELETE ON public.$table
                DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION public.check_commercial_transaction()"
            );
        }

        DB::unprepared(<<<'SQL'
            DO $$
            DECLARE
                transaction_id bigint;
            BEGIN
                FOR transaction_id IN SELECT id FROM public.transactions ORDER BY id LOOP
                    PERFORM public.assert_commercial_transaction(transaction_id);
                END LOOP;

                IF EXISTS (
                    SELECT FROM public.transaction_documents AS d
                    JOIN public.transactions AS t ON t.id = d.transaction_id
                    WHERE t.finalized_at IS NULL
                ) THEN
                    RAISE EXCEPTION 'Hay comprobantes históricos asociados a transacciones sin finalizar' USING ERRCODE = '23514';
                END IF;
            END;
            $$;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (['transactions', ...$this->details()] as $table) {
            DB::statement("DROP TRIGGER commercial_integrity ON public.$table");
        }

        DB::unprepared(<<<'SQL'
            DROP TRIGGER commercial_status_transition ON public.transactions;
            DROP TRIGGER receipt_requires_completed_transaction ON public.transaction_documents;
            DROP FUNCTION public.check_commercial_transaction();
            DROP FUNCTION public.assert_commercial_transaction(bigint);
            DROP FUNCTION public.check_commercial_status_change();
            DROP FUNCTION public.check_receipt_transaction();
            SQL);

        foreach (array_keys($this->numericColumns()) as $table) {
            DB::statement("ALTER TABLE public.$table DROP CONSTRAINT {$table}_finite_numeric");
        }
    }

    /** @return list<string> */
    private function details(): array
    {
        return ['sales', 'orders', 'transaction_items', 'transaction_payments'];
    }

    /** @return array<string, list<string>> */
    private function numericColumns(): array
    {
        return [
            'products' => ['stock_base', 'stock_threshold', 'standard_price', 'wholesale_price'],
            'product_presentations' => ['base_quantity', 'price'],
            'inventory_movements' => ['base_quantity', 'presentation_quantity'],
            'stock_alerts' => ['stock_base', 'stock_threshold'],
            'transactions' => ['gross_amount', 'discount_amount', 'charge_amount', 'net_amount'],
            'transaction_items' => ['presentation_quantity', 'base_quantity', 'unit_price', 'subtotal'],
            'transaction_payments' => ['amount'],
            'purchase_orders' => ['gross_amount', 'discount_amount', 'charge_amount', 'net_amount'],
            'purchase_order_items' => ['presentation_quantity', 'base_quantity', 'unit_price', 'subtotal'],
        ];
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** RF-032, RF-033, RF-035, RF-042 / BR-032, BR-035, BR-049. */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION public.protect_closed_transaction_header()
            RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, public, pg_temp AS $$
            BEGIN
                IF ROW(OLD.id, OLD.type, OLD.customer_id, OLD.employee_id, OLD.customer_name,
                       OLD.customer_document, OLD.occurred_at, OLD.finalized_at, OLD.gross_amount,
                       OLD.discount_amount, OLD.charge_amount, OLD.tax_amount, OLD.net_amount, OLD.notes, OLD.created_at)
                    IS DISTINCT FROM
                   ROW(NEW.id, NEW.type, NEW.customer_id, NEW.employee_id, NEW.customer_name,
                       NEW.customer_document, NEW.occurred_at, NEW.finalized_at, NEW.gross_amount,
                       NEW.discount_amount, NEW.charge_amount, NEW.tax_amount, NEW.net_amount, NEW.notes, NEW.created_at)
                    OR (OLD.status = 'Cancelled' AND
                        ROW(OLD.cancelled_at, OLD.cancelled_by, OLD.cancellation_reason)
                        IS DISTINCT FROM ROW(NEW.cancelled_at, NEW.cancelled_by, NEW.cancellation_reason)) THEN
                    RAISE EXCEPTION 'La cabecera de una transacción cerrada es inmutable' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE FUNCTION public.protect_closed_transaction_items()
            RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, public, pg_temp AS $$
            DECLARE
                affected_ids bigint[];
                tx_status text;
            BEGIN
                IF TG_OP = 'UPDATE' THEN
                    IF NEW IS NOT DISTINCT FROM OLD THEN
                        RETURN NEW;
                    END IF;
                    affected_ids := ARRAY[OLD.transaction_id, NEW.transaction_id];
                ELSE
                    affected_ids := ARRAY[OLD.transaction_id];
                END IF;

                -- Bloquea primero las cabeceras en orden para serializar la edición con el cierre.
                FOR tx_status IN
                    SELECT status FROM public.transactions WHERE id = ANY(affected_ids) ORDER BY id FOR NO KEY UPDATE
                LOOP
                    IF tx_status <> 'InProgress' THEN
                        RAISE EXCEPTION 'El detalle de una transacción cerrada es inmutable' USING ERRCODE = '23514';
                    END IF;
                END LOOP;

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER transactions_protect_closed_header
                BEFORE UPDATE ON public.transactions FOR EACH ROW
                WHEN (OLD.status IN ('Completed', 'Delivered', 'Cancelled'))
                EXECUTE FUNCTION public.protect_closed_transaction_header();

            CREATE TRIGGER commercial_closed_items
                BEFORE UPDATE OR DELETE ON public.transaction_items FOR EACH ROW
                EXECUTE FUNCTION public.protect_closed_transaction_items();
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP TRIGGER commercial_closed_items ON public.transaction_items;
            DROP TRIGGER transactions_protect_closed_header ON public.transactions;
            DROP FUNCTION public.protect_closed_transaction_items();
            DROP FUNCTION public.protect_closed_transaction_header();
            SQL);
    }
};

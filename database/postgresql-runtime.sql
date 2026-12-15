-- Ejecutar con psql como dueño de una base dedicada, tras aplicar las migraciones.
-- La cuenta indicada ya debe existir y carecer de privilegios de administración.
\set ON_ERROR_STOP on

BEGIN;

SELECT set_config('valerio.runtime_role', :'runtime_role', true) AS requested_runtime_role
\gset

DO $$
DECLARE
    runtime_role pg_roles%ROWTYPE;
BEGIN
    SELECT * INTO STRICT runtime_role FROM pg_roles
    WHERE rolname = current_setting('valerio.runtime_role');

    IF runtime_role.rolsuper OR runtime_role.rolcreatedb OR runtime_role.rolcreaterole
        OR runtime_role.rolreplication OR runtime_role.rolbypassrls
        OR pg_has_role(runtime_role.oid, (SELECT datdba FROM pg_database WHERE datname = current_database()), 'MEMBER')
        OR EXISTS (
            SELECT FROM pg_roles AS privileged
            WHERE privileged.rolname IN (
                'pg_read_all_data', 'pg_write_all_data',
                'pg_read_server_files', 'pg_write_server_files', 'pg_execute_server_program'
            ) AND pg_has_role(runtime_role.oid, privileged.oid, 'MEMBER')
        )
        OR EXISTS (
            SELECT FROM pg_class AS relation
            JOIN pg_namespace AS schema ON schema.oid = relation.relnamespace
            WHERE schema.nspname = 'public' AND pg_has_role(runtime_role.oid, relation.relowner, 'MEMBER')
        ) THEN
        RAISE EXCEPTION 'El rol % ya tiene privilegios de administración o de acceso general', runtime_role.rolname;
    END IF;
END;
$$;

REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO :"runtime_role";

GRANT SELECT, INSERT, UPDATE, DELETE ON
    public.users, public.people, public.categories, public.products,
    public.product_sizes, public.product_presentations, public.transaction_items,
    public.cache, public.cache_locks, public.sessions, public.password_reset_tokens,
    public.jobs, public.job_batches, public.failed_jobs
TO :"runtime_role";

GRANT SELECT, INSERT, DELETE ON public.customers TO :"runtime_role";
GRANT UPDATE (address, is_active, updated_at) ON public.customers TO :"runtime_role";

GRANT SELECT, INSERT, UPDATE ON
    public.transactions, public.orders, public.stock_alerts,
    public.transaction_documents, public.purchase_order_documents, public.reports
TO :"runtime_role";

GRANT SELECT, INSERT ON
    public.access_logs, public.inventory_movements, public.sales, public.transaction_payments,
    public.purchase_orders, public.purchase_order_items
TO :"runtime_role";

GRANT SELECT ON public.payment_methods, public.system_parameters TO :"runtime_role";
GRANT UPDATE (value, updated_at, updated_by) ON public.system_parameters TO :"runtime_role";

SELECT format('GRANT USAGE ON SEQUENCE %s TO %I;', sequence_name, :'runtime_role')
FROM unnest(ARRAY[
    'access_logs', 'categories', 'customers', 'failed_jobs', 'inventory_movements', 'jobs', 'people',
    'product_presentations', 'product_sizes', 'products', 'purchase_order_documents', 'purchase_order_items',
    'purchase_orders', 'reports', 'stock_alerts', 'transaction_documents', 'transaction_items',
    'transaction_payments', 'transactions', 'users'
]) AS tables(table_name)
CROSS JOIN LATERAL pg_get_serial_sequence(format('public.%I', table_name), 'id') AS sequence_name
WHERE sequence_name IS NOT NULL
\gexec

DO $$
DECLARE
    runtime_role name := current_setting('valerio.runtime_role');
BEGIN
    IF has_schema_privilege(runtime_role, 'public', 'CREATE') OR EXISTS (
        SELECT FROM unnest(ARRAY[
            'public.access_logs', 'public.inventory_movements', 'public.purchase_orders', 'public.purchase_order_items'
        ]) AS history(table_name)
        WHERE has_table_privilege(runtime_role, table_name, 'UPDATE, DELETE, TRUNCATE')
    ) THEN
        RAISE EXCEPTION 'El rol % tiene permisos previos incompatibles con la ejecución', runtime_role;
    END IF;
END;
$$;

COMMIT;

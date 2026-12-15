<?php

namespace App\Actions\Reporting;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type Table array{title: string, headers: list<string>, rows: list<list<string>>}
 */
class CommercialReport
{
    /**
     * RF-043, RF-046, RF-047 / CU-42, CU-43, CU-44.
     *
     * @return array{tables: list<Table>, activity: list<array{label: string, Sale: int, Order: int}>}
     */
    public function handle(string $report, CarbonImmutable $start, CarbonImmutable $end, int $limit): array
    {
        return DB::transaction(function () use ($report, $start, $end, $limit): array {
            if (DB::getDriverName() === 'pgsql' && DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            }

            return $this->snapshot($report, $start, $end, $limit);
        });
    }

    /** @return array{tables: list<Table>, activity: list<array{label: string, Sale: int, Order: int}>} */
    private function snapshot(string $report, CarbonImmutable $start, CarbonImmutable $end, int $limit): array
    {
        $transactions = DB::table('transactions as tx')->whereIn('tx.status', ['Completed', 'Delivered'])
            ->where('tx.finalized_at', '>=', $start->utc())->where('tx.finalized_at', '<', $end->addDay()->utc());

        if ($report === 'rotation') {
            return ['tables' => [$this->rotation($transactions, $limit)], 'activity' => []];
        }

        $tables = [$this->modalities($transactions), $this->payments($transactions)];
        $activity = [];
        if ($report === 'monthly') {
            [$days, $activity] = $this->days($transactions, $start, $end);
            $tables[] = $days;
            $tables[] = $this->categories($transactions);
        }

        return ['tables' => $tables, 'activity' => $activity];
    }

    /** @return Table */
    private function rotation(Builder $transactions, int $limit): array
    {
        $ranked = (clone $transactions)->join('transaction_items as items', 'items.transaction_id', '=', 'tx.id')
            ->groupBy('items.product_id')
            ->selectRaw('items.product_id, SUM(items.quantity) as units, SUM(items.subtotal) as revenue')
            ->orderByDesc('units')->orderByDesc('revenue')->orderBy('items.product_id')->limit($limit);
        $rows = DB::query()->fromSub($ranked, 'ranked')->join('products', 'products.id', '=', 'ranked.product_id')
            ->orderByDesc('ranked.units')->orderByDesc('ranked.revenue')->orderBy('ranked.product_id')->get();

        return $this->table('Productos con mayor rotación', ['Producto', 'Unidades vendidas', 'Importe'], $rows->map(
            fn (\stdClass $row): array => [$this->text($row->name), $this->text($row->units), $this->money($row->revenue)],
        )->all());
    }

    /** @return Table */
    private function modalities(Builder $transactions): array
    {
        $rows = (clone $transactions)->leftJoin('orders', 'orders.transaction_id', '=', 'tx.id')
            ->selectRaw('tx.type, orders.type as order_type, COUNT(*) as operations, SUM(tx.net_amount) as total')
            ->groupBy('tx.type', 'orders.type')->orderBy('tx.type')->orderBy('orders.type')->get();
        $labels = ['Sale' => 'Ventas', 'Special' => 'Pedidos especiales', 'Delivery' => 'Pedidos a domicilio'];

        return $this->table('Resumen por modalidad', ['Modalidad', 'Operaciones', 'Importe'], $rows->map(function (\stdClass $row) use ($labels): array {
            $type = $row->type === 'Sale' ? 'Sale' : $this->text($row->order_type);

            return [$labels[$type] ?? $type, $this->text($row->operations), $this->money($row->total)];
        })->all());
    }

    /** @return Table */
    private function payments(Builder $transactions): array
    {
        $rows = (clone $transactions)->join('transaction_payments as payment', 'payment.transaction_id', '=', 'tx.id')
            ->join('payment_methods as method', 'method.id', '=', 'payment.payment_method_id')
            ->groupBy('method.id', 'method.name')->orderBy('method.id')
            ->selectRaw('method.name, SUM(payment.amount) as total')->get();

        return $this->table('Pagos por medio', ['Medio de pago', 'Importe'], $rows->map(
            fn (\stdClass $row): array => [$this->text($row->name), $this->money($row->total)],
        )->all());
    }

    /** @return Table */
    private function categories(Builder $transactions): array
    {
        $rows = (clone $transactions)->join('transaction_items as items', 'items.transaction_id', '=', 'tx.id')
            ->selectRaw('items.category_name, SUM(items.quantity) as units, SUM(items.subtotal) as total')
            ->groupBy('items.category_name')->orderByDesc('total')->orderBy('items.category_name')->get();

        return $this->table('Categorías por subtotal de productos', ['Categoría', 'Unidades', 'Subtotal'], $rows->map(
            fn (\stdClass $row): array => [$this->text($row->category_name), $this->text($row->units), $this->money($row->total)],
        )->all());
    }

    /** @return array{Table, list<array{label: string, Sale: int, Order: int}>} */
    private function days(Builder $transactions, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $days = [];
        for ($day = $start; $day <= $end; $day = $day->addDay()) {
            $days[$day->toDateString()] = ['label' => $day->format('d'), 'Sale' => 0, 'Order' => 0, 'amount' => BigDecimal::zero()];
        }

        foreach ((clone $transactions)->get(['tx.finalized_at', 'tx.type', 'tx.net_amount']) as $row) {
            $date = CarbonImmutable::parse($this->text($row->finalized_at), 'UTC')->setTimezone($start->getTimezone())->toDateString();
            $type = $row->type;
            if (isset($days[$date]) && ($type === 'Sale' || $type === 'Order')) {
                $days[$date][$type]++;
                $days[$date]['amount'] = $days[$date]['amount']->plus($this->text($row->net_amount));
            }
        }

        $formatted = [];
        $activity = [];
        foreach ($days as $date => $day) {
            $formatted[] = [$date, (string) $day['Sale'], (string) $day['Order'], 'S/ '.$day['amount']->toScale(2)];
            $activity[] = ['label' => $day['label'], 'Sale' => $day['Sale'], 'Order' => $day['Order']];
        }

        return [$this->table('Actividad por día', ['Fecha', 'Ventas', 'Pedidos', 'Importe'], $formatted), $activity];
    }

    /**
     * @param  list<string>  $headers
     * @param  array<int, list<string>>  $rows
     * @return Table
     */
    private function table(string $title, array $headers, array $rows): array
    {
        return ['title' => $title, 'headers' => $headers, 'rows' => array_values($rows)];
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function money(mixed $value): string
    {
        return 'S/ '.BigDecimal::of(is_numeric($value) ? (string) $value : '0')->toScale(2, RoundingMode::HalfUp);
    }
}

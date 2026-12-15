<?php

namespace App\Actions\Reporting;

use App\Domain\Catalog\ProductType;
use App\Models\Customer;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type RevenuePoint array{date: string, sales: int, orders: int}
 * @phpstan-type ActivityPoint array{label: string, Sale: int, Order: int}
 */
class DashboardMetrics
{
    /**
     * @param  Builder<Product>  $activeProducts
     * @return array{
     *     activity: list<ActivityPoint>,
     *     revenue: list<RevenuePoint>,
     *     customers: list<array{date: string, count: int}>,
     *     orders: array{Delivered: int, InProgress: int, Cancelled: int},
     *     inStock: int,
     *     categories: list<array{x: string, y: float}>
     * }
     */
    public function handle(CarbonImmutable $today, int $activityDays, Builder $activeProducts): array
    {
        [$activity, $revenue] = $this->commercialActivity($today, $activityDays);
        $statuses = DB::table('transactions')->where('type', 'Order')
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')
            ->map(static fn (mixed $count): int => is_numeric($count) ? (int) $count : 0);
        $inStock = (clone $activeProducts)->where(static function (Builder $products): void {
            $products->where(static fn (Builder $standard): Builder => $standard
                ->where('type', '<>', ProductType::Clothing->value)->where('stock_base', '>', 0))
                ->orWhere(static fn (Builder $clothing): Builder => $clothing
                    ->where('type', ProductType::Clothing->value)->whereRelation('sizes', 'stock', '>', 0));
        })->count();

        return [
            'activity' => $activity,
            'revenue' => $revenue,
            'customers' => $this->customerGrowth($today),
            'orders' => [
                'Delivered' => $statuses->get('Delivered', 0),
                'InProgress' => $statuses->get('InProgress', 0),
                'Cancelled' => $statuses->get('Cancelled', 0),
            ],
            'inStock' => $inStock,
            'categories' => $this->salesByCategory($today),
        ];
    }

    /** @return array{list<ActivityPoint>, list<RevenuePoint>} */
    private function commercialActivity(CarbonImmutable $today, int $activityDays): array
    {
        $start = $today->subDays(364);
        $daily = [];

        for ($day = $start; $day <= $today; $day = $day->addDay()) {
            $date = $day->toDateString();
            $daily[$date] = [
                'date' => $date, 'label' => $day->format('d/m'),
                'Sale' => 0, 'Order' => 0, 'sales' => 0, 'orders' => 0,
            ];
        }

        $completed = DB::table('transactions')->whereIn('status', ['Completed', 'Delivered'])
            ->where('finalized_at', '>=', $start->utc())->where('finalized_at', '<', $today->addDay()->utc())
            ->select(['type', 'finalized_at', 'net_amount'])->cursor();

        foreach ($completed as $transaction) {
            $finalizedAt = $transaction->finalized_at;
            $type = $transaction->type;
            $amount = $transaction->net_amount;
            if (! is_string($finalizedAt) || ($type !== 'Sale' && $type !== 'Order') || ! is_numeric($amount)) {
                continue;
            }

            $date = CarbonImmutable::parse($finalizedAt, 'UTC')->setTimezone($today->getTimezone())->toDateString();
            if (isset($daily[$date])) {
                $daily[$date][$type]++;
                $column = $type === 'Sale' ? 'sales' : 'orders';
                $daily[$date][$column] += (int) round((float) $amount * 100);
            }
        }

        $days = array_values($daily);
        $activity = array_map(
            static fn (array $day): array => ['label' => $day['label'], 'Sale' => $day['Sale'], 'Order' => $day['Order']],
            array_slice($days, -$activityDays),
        );
        $revenue = array_map(
            static fn (array $day): array => ['date' => $day['date'], 'sales' => $day['sales'], 'orders' => $day['orders']],
            $days,
        );

        return [$activity, $revenue];
    }

    /** @return list<array{date: string, count: int}> */
    private function customerGrowth(CarbonImmutable $today): array
    {
        $start = $today->subDays(6);
        $days = [];
        for ($day = $start; $day <= $today; $day = $day->addDay()) {
            $date = $day->toDateString();
            $days[$date] = ['date' => $date, 'count' => 0];
        }

        $customers = Customer::query()->where('is_generic', false)
            ->where('created_at', '>=', $start)->where('created_at', '<', $today->addDay())
            ->toBase()->pluck('created_at');
        foreach ($customers as $createdAt) {
            if (! is_string($createdAt)) {
                continue;
            }

            $date = CarbonImmutable::parse($createdAt, $today->getTimezone())->toDateString();
            if (isset($days[$date])) {
                $days[$date]['count']++;
            }
        }

        return array_values($days);
    }

    /** @return list<array{x: string, y: float}> */
    private function salesByCategory(CarbonImmutable $today): array
    {
        $rows = DB::table('transactions as tx')
            ->where('tx.status', 'Completed')
            ->where('tx.finalized_at', '>=', $today->subDays(29)->utc())
            ->where('tx.finalized_at', '<', $today->addDay()->utc())
            ->join('transaction_items as items', 'items.transaction_id', '=', 'tx.id')
            ->selectRaw('items.category_name, SUM(items.subtotal) AS subtotal')
            ->groupBy('items.category_name')->havingRaw('SUM(items.subtotal) > 0')
            ->orderByDesc('subtotal')->orderBy('items.category_name')->get();

        $categories = [];
        foreach ($rows as $row) {
            if (is_string($row->category_name) && is_numeric($row->subtotal)) {
                $categories[] = ['x' => $row->category_name, 'y' => (float) $row->subtotal];
            }
        }

        return $categories;
    }
}

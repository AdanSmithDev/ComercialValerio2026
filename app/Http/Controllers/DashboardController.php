<?php

namespace App\Http\Controllers;

use App\Actions\Auth\AccessAuditAlert;
use App\Actions\Reporting\DashboardMetrics;
use App\Domain\Catalog\ProductType;
use App\Models\Customer;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AccessAuditAlert $auditAlert, DashboardMetrics $metrics): View
    {
        $byType = Product::query()->withoutArchived()->selectRaw('type, COUNT(*) as total')->groupBy('type')
            ->toBase()->pluck('total', 'type');
        $catalogSeries = array_map(static function (ProductType $type) use ($byType): array {
            $count = $byType->get($type->value, 0);

            return ['label' => $type->label(), 'count' => is_numeric($count) ? (int) $count : 0];
        }, ProductType::cases());

        $days = $request->integer('days') === 30 ? 30 : 7;
        $activeProducts = Product::query()->availableForCatalog();
        $activeProductCount = $activeProducts->count();
        $dashboard = $metrics->handle(CarbonImmutable::today(), $days, $activeProducts);
        $activity = $dashboard['activity'];
        unset($dashboard['activity']);

        return view('dashboard.index', [
            'customerCount' => Customer::query()->where('is_generic', false)->count(),
            'productCount' => array_sum(array_column($catalogSeries, 'count')),
            'activeProductCount' => $activeProductCount,
            'pendingStockAlerts' => DB::table('stock_alerts')->whereNull('processed_at')
                ->whereIn('product_id', Product::query()->withoutArchived()->select('id'))->count(),
            'catalogSeries' => $catalogSeries,
            'activityDays' => $days,
            'activitySeries' => $activity,
            'activityCount' => array_sum(array_column($activity, 'Sale')) + array_sum(array_column($activity, 'Order')),
            'pendingOrders' => $dashboard['orders']['InProgress'],
            'dashboardCharts' => [...$dashboard, 'activeProducts' => $activeProductCount],
            'lastAccessAuditFailure' => Gate::allows('access-administration') ? $auditAlert->lastFailure() : null,
        ]);
    }
}

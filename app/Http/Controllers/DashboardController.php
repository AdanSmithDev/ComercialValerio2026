<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\ProductType;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $byType = Product::query()->selectRaw('type, COUNT(*) as total')->groupBy('type')
            ->toBase()->pluck('total', 'type');
        $catalogSeries = array_map(static function (ProductType $type) use ($byType): array {
            $count = $byType->get($type->value, 0);

            return ['label' => $type->label(), 'count' => is_numeric($count) ? (int) $count : 0];
        }, ProductType::cases());

        return view('dashboard.index', [
            'customerCount' => Customer::query()->where('is_generic', false)->count(),
            'productCount' => array_sum(array_column($catalogSeries, 'count')),
            'activeProductCount' => Product::query()->where('status', ProductStatus::Active->value)->whereRelation('category', 'is_active', true)->count(),
            'pendingStockAlerts' => DB::table('stock_alerts')->whereNull('processed_at')->count(),
            'catalogSeries' => $catalogSeries,
        ]);
    }
}

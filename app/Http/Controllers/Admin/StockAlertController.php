<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\ProcessStockAlert;
use App\Domain\Catalog\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProcessStockAlertRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class StockAlertController extends Controller
{
    public function index(): View
    {
        $alerts = DB::table('stock_alerts as alert')
            ->join('products as product', 'product.id', '=', 'alert.product_id')
            ->join('categories as category', 'category.id', '=', 'product.category_id')
            ->leftJoin('users as actor', 'actor.id', '=', 'alert.processed_by')
            ->select(['alert.*', 'product.name', 'product.unit', 'product.status', 'category.is_active as category_active', 'actor.name as actor_name'])
            ->orderByRaw('CASE WHEN alert.processed_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('alert.id')->paginate(20);

        return view('admin.inventory.alerts', ['alerts' => $alerts]);
    }

    public function edit(Product $product): View
    {
        abort_unless($product->status === ProductStatus::InactiveThreshold
            && DB::table('stock_alerts')->where('product_id', $product->getKey())->whereNull('processed_at')->exists(), 404);

        return view('admin.inventory.process-alert', ['product' => $product->load('sizes')]);
    }

    public function update(ProcessStockAlertRequest $request, Product $product, ProcessStockAlert $process): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $process->handle($product, $actor, $request->integer('lock_version'));

        return redirect()->route('admin.inventory.alerts.index')->with('status', 'Alerta procesada. El producto queda habilitado hasta agotar su stock.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\Inventory\RecordStockMovement;
use App\Http\Requests\Inventory\ChangeStockRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->user()?->can('preview-metis')) {
            return view('inventory.index');
        }

        $search = $request->query('q');
        $query = Product::query()->withoutArchived()->with(['category:id,name', 'sizes', 'presentations']);
        if (is_string($search) && $search !== '') {
            $term = Product::nameKey(mb_substr($search, 0, 120));
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_', '[' => '![']).'%';
            $query->whereRaw("name_key LIKE ? ESCAPE '!'", [$pattern]);
        }

        return view('inventory.index', [
            'products' => $query->orderBy('name_key')->orderBy('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request, Product $product): View
    {
        return view('inventory.form', [
            'product' => $product->load(['sizes', 'presentations']),
            'adjustment' => $request->routeIs('admin.inventory.adjustments.create'),
        ]);
    }

    public function store(ChangeStockRequest $request, Product $product, RecordStockMovement $record): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $adjustment = $request->routeIs('admin.inventory.adjustments.store');
        $record->handle(
            $product, $actor, $request->integer('lock_version'), $request->integer('quantity'),
            $request->filled('variant_id') ? $request->integer('variant_id') : null,
            $adjustment, $request->filled('reason') ? $request->string('reason')->toString() : null,
        );

        return redirect()->route($adjustment ? 'admin.inventory.movements.index' : 'inventory.index')
            ->with('status', $adjustment ? 'Ajuste registrado.' : 'Ingreso de stock registrado.');
    }
}

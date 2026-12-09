<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\InventoryTimestamp;
use App\Domain\Inventory\MovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterInventoryHistoryRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class InventoryHistoryController extends Controller
{
    /** RF-029 / CU-29. */
    public function __invoke(FilterInventoryHistoryRequest $request): View
    {
        if ($request->user()?->can('preview-metis')) {
            return view('admin.inventory.movements');
        }

        $query = DB::table('inventory_movements as movement')
            ->join('products as product', 'product.id', '=', 'movement.product_id')
            ->join('users as employee', 'employee.id', '=', 'movement.user_id')
            ->select(['movement.*', 'product.name as product_name', 'employee.name as employee_name']);

        foreach (['category' => 'product.category_id', 'product' => 'movement.product_id', 'employee' => 'movement.user_id'] as $field => $column) {
            if ($request->filled($field)) {
                $query->where($column, $request->integer($field));
            }
        }

        if ($request->filled('type')) {
            $query->where('movement.type', $request->string('type')->toString());
        }
        $from = $request->date('from', 'Y-m-d');
        $to = $request->date('to', 'Y-m-d');
        if ($from !== null) {
            $query->where('movement.created_at', '>=', InventoryTimestamp::format($from->startOfDay()->utc()));
        }
        if ($to !== null) {
            $query->where('movement.created_at', '<', InventoryTimestamp::format($to->startOfDay()->addDay()->utc()));
        }

        return view('admin.inventory.movements', [
            'movements' => $query->orderByDesc('movement.created_at')->orderByDesc('movement.id')->paginate(20)->withQueryString(),
            'categories' => Category::query()->orderBy('name_key')->pluck('name', 'id')->all(),
            'products' => Product::query()->orderBy('name_key')->pluck('name', 'id')->all(),
            'employees' => User::query()->orderBy('name')->pluck('name', 'id')->all(),
            'types' => collect(MovementType::cases())->mapWithKeys(static fn (MovementType $type): array => [$type->value => $type->label()])->all(),
        ]);
    }
}

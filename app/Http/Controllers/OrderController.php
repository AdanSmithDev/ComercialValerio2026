<?php

namespace App\Http\Controllers;

use App\Actions\Commerce\BuildCommercialCatalog;
use App\Actions\Orders\ManageOrder;
use App\Http\Requests\Orders\CancelOrderRequest;
use App\Http\Requests\Orders\DeliverOrderRequest;
use App\Http\Requests\Orders\SaveOrderRequest;
use App\Http\StockQuantity;
use App\Models\CommercialTransaction;
use App\Models\Customer;
use App\Models\SystemParameter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    /** RF-032 / CU-41. */
    public function index(Request $request): View
    {
        if (Gate::allows('preview-metis')) {
            return view('orders.preview-index');
        }

        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'in:Delivery,Special'],
            'status' => ['nullable', 'in:InProgress,Delivered,Cancelled'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'category' => ['nullable', 'string', 'max:120'],
            'product' => ['nullable', 'string', 'max:120'],
        ]);

        $orders = CommercialTransaction::query()->where('transactions.type', 'Order')->with('employee')
            ->join('orders', 'orders.transaction_id', '=', 'transactions.id')->select('transactions.*', 'orders.type as order_kind');

        foreach (['type' => 'orders.type', 'status' => 'transactions.status'] as $field => $column) {
            if ($request->filled($field)) {
                $orders->where($column, $request->string($field)->toString());
            }
        }

        if ($request->filled('q')) {
            $orders->whereLike('transactions.customer_name', '%'.$request->string('q')->toString().'%');
        }

        if ($request->filled('from')) {
            $orders->where('transactions.occurred_at', '>=', CarbonImmutable::parse($request->string('from')->toString())->startOfDay()->utc());
        }
        if ($request->filled('to')) {
            $orders->where('transactions.occurred_at', '<', CarbonImmutable::parse($request->string('to')->toString())->addDay()->startOfDay()->utc());
        }

        if ($request->anyFilled(['category', 'product'])) {
            $orders->whereExists(static function (Builder $items) use ($request): void {
                $items->selectRaw('1')->from('transaction_items')->whereColumn('transaction_id', 'transactions.id');
                foreach (['category', 'product'] as $filter) {
                    if ($request->filled($filter)) {
                        $items->whereLike($filter.'_name', '%'.$request->string($filter)->toString().'%');
                    }
                }
            });
        }

        return view('orders.index', [
            'orders' => $orders->latest('transactions.occurred_at')->latest('transactions.id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request, BuildCommercialCatalog $catalog): View
    {
        $special = $request->routeIs('orders.special.create');
        if (Gate::allows('preview-metis')) {
            return view('orders.preview-create', ['special' => $special]);
        }

        return $this->form($catalog, $special ? 'Special' : 'Delivery');
    }

    public function store(SaveOrderRequest $request, ManageOrder $orders): RedirectResponse
    {
        abort_if(Gate::allows('preview-metis'), 404);

        $order = $orders->create(
            $request->actor(), $request->routeIs('orders.special.store') ? 'Special' : 'Delivery',
            $request->integer('customer_id'), strtolower($request->string('submission_id')->toString()),
            $request->lines(), $request->boolean('uses_gas_voucher'), $request->notes(),
        );

        return redirect()->route('orders.show', $order)->with('status', 'Pedido registrado.');
    }

    public function edit(int $order, BuildCommercialCatalog $catalog): View
    {
        $transaction = $this->findOrder($order);
        abort_unless($transaction->status === 'InProgress', 404);
        /** @var object{type: string, uses_gas_voucher: bool} $details */
        $details = DB::table('orders')->where('transaction_id', $order)->sole();

        return $this->form($catalog, $details->type, $transaction, $details->uses_gas_voucher);
    }

    public function update(SaveOrderRequest $request, int $order, ManageOrder $orders): RedirectResponse
    {
        $orders->update(
            $order, $request->actor(), $request->integer('lock_version'),
            $request->lines(), $request->boolean('uses_gas_voucher'), $request->notes(),
        );

        return redirect()->route('orders.show', $order)->with('status', 'Pedido actualizado.');
    }

    /** RF-042 / CU-40. */
    public function show(int $order): View
    {
        return view('orders.show', [
            'order' => $this->findOrder($order),
            'details' => DB::table('orders')->where('transaction_id', $order)->sole(),
            'items' => DB::table('transaction_items')->where('transaction_id', $order)->orderBy('line_number')->get(),
            'revisions' => DB::table('purchase_orders')->where('order_id', $order)->orderByDesc('version')->get(['id', 'version', 'generated_at']),
            'payments' => DB::table('transaction_payments')->join('payment_methods', 'payment_methods.id', '=', 'payment_method_id')
                ->where('transaction_id', $order)->orderBy('payment_method_id')->get(['payment_methods.name', 'amount']),
            'methods' => DB::table('payment_methods')->where('is_active', true)->orderBy('id')->get(['code', 'name']),
        ]);
    }

    public function deliver(DeliverOrderRequest $request, int $order, ManageOrder $orders): RedirectResponse
    {
        $orders->deliver($order, $request->actor(), $request->integer('lock_version'), $request->payments());

        return redirect()->route('orders.show', $order)->with('status', 'Entrega registrada.');
    }

    public function cancel(CancelOrderRequest $request, int $order, ManageOrder $orders): RedirectResponse
    {
        $orders->cancel($order, $request->actor(), $request->integer('lock_version'), $request->string('reason')->toString());

        return redirect()->route('orders.show', $order)->with('status', 'Pedido cancelado.');
    }

    private function findOrder(int $id): CommercialTransaction
    {
        return CommercialTransaction::query()->where('type', 'Order')->with('employee')->findOrFail($id);
    }

    private function form(BuildCommercialCatalog $catalog, string $type, ?CommercialTransaction $order = null, bool $voucher = false): View
    {
        $items = $order === null ? [] : DB::table('transaction_items')->where('transaction_id', $order->id)->orderBy('line_number')
            ->get(['product_id', 'product_size_id', 'product_presentation_id', 'quantity'])->all();
        /** @var list<int> $reservedIds */
        $reservedIds = array_column($items, 'product_id');

        return view('orders.form', [
            'order' => $order, 'special' => $type === 'Special', 'products' => StockQuantity::withCatalogLabels($catalog->handle($type, $reservedIds)),
            'customers' => $order === null ? Customer::query()->where('is_active', true)->where('is_generic', false)->with('person')->orderBy('id')->get() : [],
            'lines' => array_map(static fn (\stdClass $item): array => [
                'product_id' => $item->product_id, 'variant_id' => $item->product_size_id ?? $item->product_presentation_id,
                'quantity' => $item->quantity,
            ], $items),
            'submissionId' => (string) Str::uuid(), 'voucher' => $voucher,
            'parameters' => SystemParameter::query()->whereIn('key', ['DELIVERY_FEE', 'GAS_VOUCHER_DISCOUNT', 'SPECIAL_ORDER_MIN_YARNS'])->pluck('value', 'key'),
        ]);
    }
}

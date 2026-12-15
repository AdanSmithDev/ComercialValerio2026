<?php

namespace App\Http\Controllers;

use App\Actions\Commerce\BuildCommercialCatalog;
use App\Actions\Sales\CancelSale;
use App\Actions\Sales\RegisterSale;
use App\Domain\Catalog\ProductType;
use App\Http\Requests\Sales\CancelSaleRequest;
use App\Http\Requests\Sales\RegisterSaleRequest;
use App\Http\StockQuantity;
use App\Models\CommercialTransaction;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SaleController extends Controller
{
    /** RF-032 / CU-41: historial de ventas. */
    public function index(Request $request): View
    {
        if (Gate::allows('preview-metis')) {
            return view('sales.preview');
        }

        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'category' => ['nullable', 'string', 'max:120'],
            'product' => ['nullable', 'string', 'max:120'],
        ]);
        $sales = CommercialTransaction::query()->where('type', 'Sale')->with('employee');

        if ($request->filled('from')) {
            $sales->where('occurred_at', '>=', CarbonImmutable::parse($request->string('from')->toString())->startOfDay()->utc());
        }

        if ($request->filled('to')) {
            $sales->where('occurred_at', '<', CarbonImmutable::parse($request->string('to')->toString())->addDay()->startOfDay()->utc());
        }

        if ($request->anyFilled(['category', 'product'])) {
            $sales->whereExists(static function (Builder $lines) use ($request): void {
                $lines->selectRaw('1')->from('transaction_items')->whereColumn('transaction_id', 'transactions.id');

                foreach (['category', 'product'] as $filter) {
                    if ($request->filled($filter)) {
                        $lines->whereLike($filter.'_name', '%'.$request->string($filter)->toString().'%');
                    }
                }
            });
        }

        return view('sales.index', ['sales' => $sales->latest('occurred_at')->latest('id')->paginate(15)->withQueryString()]);
    }

    public function create(BuildCommercialCatalog $catalog): View
    {
        $customers = Customer::query()->where('is_active', true)
            ->with('person:id,first_names,last_names,dni,phone')
            ->orderByDesc('is_generic')->orderBy('id')->get()
            ->map(static fn (Customer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->is_generic ? 'Cliente genérico' : trim($customer->person?->first_names.' '.$customer->person?->last_names),
                'generic' => $customer->is_generic,
                'dni' => $customer->is_generic ? null : $customer->person?->dni,
                'phone' => $customer->is_generic ? null : $customer->person?->phone,
            ])->all();

        return view('sales.create', [
            'products' => StockQuantity::withCatalogLabels($catalog->handle()),
            'customers' => $customers,
            'methods' => DB::table('payment_methods')->where('is_active', true)->orderBy('id')->get(['code', 'name']),
            'types' => ProductType::cases(),
            'submissionId' => (string) Str::uuid(),
        ]);
    }

    public function store(RegisterSaleRequest $request, RegisterSale $registerSale): JsonResponse|RedirectResponse
    {
        abort_if(Gate::allows('preview-metis'), 404);
        $data = $request->saleData();
        $sale = $registerSale->handle($data['user'], $data['submission'], $data['customer'], $data['lines'], $data['payments']);
        $location = route('sales.show', $sale);

        return $request->expectsJson() ? response()->json(['location' => $location]) : redirect()->to($location);
    }

    /** RF-042 / CU-40: detalle histórico de venta. */
    public function show(int $sale): View
    {
        return view('sales.show', [
            'sale' => CommercialTransaction::query()->where('type', 'Sale')->with('employee')->findOrFail($sale),
            'items' => DB::table('transaction_items')->where('transaction_id', $sale)->orderBy('line_number')->get(),
            'payments' => DB::table('transaction_payments')->join('payment_methods', 'payment_methods.id', '=', 'payment_method_id')
                ->where('transaction_id', $sale)->orderBy('payment_method_id')->get(['payment_methods.name', 'amount']),
        ]);
    }

    public function confirmCancellation(int $sale): View
    {
        return view('sales.confirm-cancellation', [
            'sale' => CommercialTransaction::query()->where('type', 'Sale')->findOrFail($sale),
        ]);
    }

    public function cancel(CancelSaleRequest $request, int $sale, CancelSale $cancelSale): RedirectResponse
    {
        $cancelSale->handle($sale, $request->actor(), $request->string('reason')->toString());

        return redirect()->route('sales.show', $sale)->with('status', 'Venta cancelada. Stock devuelto.');
    }
}

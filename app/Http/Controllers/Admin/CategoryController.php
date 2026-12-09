<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\ManageCategoryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterCategoriesRequest;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryStatusRequest;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(FilterCategoriesRequest $request): View
    {
        $query = Category::query()->withCount('products')
            ->when($request->filled('q'), static fn (Builder $categories) => $categories->whereLike(
                'name_key', '%'.Category::nameKey($request->string('q')->toString()).'%',
            ))
            ->when($request->filled('status'), static fn (Builder $categories) => $categories->where(
                'is_active', $request->string('status')->toString() === 'active',
            ));

        return view('admin.categories.index', [
            'categories' => $query->orderBy('name_key')->orderBy('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => null]);
    }

    /** RF-014 / CU-14. */
    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $this->save($request, new Category);

        return $this->redirect('Categoría registrada.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    /** RF-015 / CU-15. */
    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->save($request, $category);

        return $this->redirect('Categoría actualizada.');
    }

    public function confirmStatus(Category $category): View
    {
        return view('admin.categories.confirm', ['category' => $category, 'deleting' => false]);
    }

    public function changeStatus(UpdateCategoryStatusRequest $request, Category $category, ManageCategoryStatus $manage): RedirectResponse
    {
        $manage->handle($category, $request->boolean('is_active'), $request->boolean('reactivate_products'));

        return $this->redirect('Estado de la categoría actualizado.');
    }

    public function confirmDeletion(Category $category): View
    {
        return view('admin.categories.confirm', ['category' => $category->loadCount('products'), 'deleting' => true]);
    }

    /** RF-026 / CU-17. */
    public function destroy(Category $category): RedirectResponse
    {
        DB::transaction(static function () use ($category): void {
            $current = Category::query()->whereKey($category->getKey())->lockForUpdate()->firstOrFail();

            if ($current->products()->exists()) {
                throw ValidationException::withMessages(['category' => 'La categoría tiene productos asociados y no se puede eliminar.']);
            }

            $current->delete();
        }, 3);

        return $this->redirect('Categoría eliminada.');
    }

    private function save(SaveCategoryRequest $request, Category $category): void
    {
        $name = $request->string('name')->toString();
        $nameKey = Category::nameKey($name);

        try {
            $category->fill([
                'name' => $name,
                'name_key' => $nameKey,
                'description' => $request->validated('description'),
            ])->save();
        } catch (QueryException $exception) {
            $duplicate = $exception instanceof UniqueConstraintViolationException
                || (($exception->errorInfo[0] ?? null) === '23000' && in_array($exception->errorInfo[1] ?? null, [2601, 2627, '2601', '2627'], true));
            if (! $duplicate) {
                throw $exception;
            }
            throw ValidationException::withMessages(['name' => 'Ya existe una categoría con ese nombre.']);
        }
    }

    private function redirect(string $message): RedirectResponse
    {
        return redirect()->route('admin.categories.index')->with('status', $message);
    }
}

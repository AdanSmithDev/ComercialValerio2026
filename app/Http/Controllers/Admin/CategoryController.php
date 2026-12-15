<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\ManageCategoryStatus;
use App\Actions\Catalog\SaveCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterCategoriesRequest;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryStatusRequest;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryController extends Controller
{
    public function __construct(private readonly SaveCategory $saveCategory) {}

    public function index(FilterCategoriesRequest $request): View
    {
        $query = Category::query()->withoutArchived()->withCount('products')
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
        $this->save($request, null);

        return $this->redirect('Categoría registrada.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function image(Category $category, string $filename): StreamedResponse
    {
        $path = Category::IMAGE_UPLOAD_DIRECTORY.'/'.$filename;
        $disk = Storage::disk('local');
        abort_unless($category->image_path === $path && $disk->exists($path), 404);

        return $disk->response($path, $filename, ['X-Content-Type-Options' => 'nosniff']);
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
            if ($current->image_path !== null) {
                $imagePath = $current->image_path;
                DB::afterCommit(static fn (): bool => Storage::disk('local')->delete($imagePath));
            }
        }, 3);

        return $this->redirect('Categoría eliminada.');
    }

    private function save(SaveCategoryRequest $request, ?Category $category): void
    {
        $image = $request->file('image');
        $description = $request->validated('description');
        $this->saveCategory->handle(
            $category,
            $request->string('name')->toString(),
            is_string($description) ? $description : null,
            $image instanceof UploadedFile ? ['filename' => $image->hashName(), 'temporaryPath' => $image->path()] : null,
        );
    }

    private function redirect(string $message): RedirectResponse
    {
        return redirect()->route('admin.categories.index')->with('status', $message);
    }
}

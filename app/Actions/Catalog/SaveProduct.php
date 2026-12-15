<?php

namespace App\Actions\Catalog;

use App\Actions\Inventory\EvaluateStockThreshold;
use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveProduct
{
    public function __construct(private readonly EvaluateStockThreshold $threshold, private readonly DeleteProduct $deletion) {}

    /**
     * RF-017–022 / CU-19–24.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, array{stock: int, is_active: bool}>  $sizes
     * @param  array<string, array{price: string, is_active: bool}>  $presentations
     * @param  array{filename: string, temporaryPath: string}|null  $image
     */
    public function handle(?Product $product, ProductType $type, int $categoryId, array $attributes, int $initialStock, array $sizes, array $presentations, User $actor, int $version, ?array $image = null): Product
    {
        $imagePath = $image === null ? null : Storage::disk('local')->putFileAs(
            Product::IMAGE_UPLOAD_DIRECTORY, $image['temporaryPath'], $image['filename'],
        );
        if ($imagePath === false) {
            throw ValidationException::withMessages(['image' => 'No se pudo guardar la imagen.']);
        }

        try {
            [$saved, $previousImagePath] = DB::transaction(function () use ($product, $type, $categoryId, $attributes, $initialStock, $sizes, $presentations, $actor, $version, $imagePath): array {
                $category = Category::query()->whereKey($categoryId)->lockForUpdate()->firstOrFail();
                $current = $product === null ? new Product : Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
                if ($product !== null && $current->lock_version !== $version) {
                    throw ValidationException::withMessages(['lock_version' => 'El producto cambió. Vuelve a abrir la edición para revisar los valores actuales.']);
                }

                if ($category->archived_at !== null || (! $category->is_active && ($product === null || $current->category_id !== $categoryId))) {
                    throw ValidationException::withMessages(['category_id' => 'Selecciona una categoría activa.']);
                }

                $current->fill($attributes);
                $previousImagePath = $current->uploadedImagePath();
                if ($imagePath !== null) {
                    $current->reference_image_path = $imagePath;
                }
                if ($product === null) {
                    $current->fill([
                        'type' => $type,
                        'status' => ProductStatus::Active,
                        'stock_base' => $initialStock,
                        'ignore_threshold_until_zero' => false,
                    ]);
                } else {
                    $current->lock_version++;
                }
                $current->save();

                match ($type) {
                    ProductType::Fixed => $this->recordOpeningStock($current, $actor, $initialStock),
                    ProductType::Clothing => $this->syncSizes($current, $actor, $sizes, $product === null),
                    ProductType::Fractional => $this->syncPresentations($current, $presentations),
                };

                $this->threshold->handle($current);

                return [$current, $previousImagePath];
            }, 3);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('local')->delete($imagePath);
            }

            $nameConflict = str_contains($exception->getMessage(), 'products_name') || str_contains($exception->getMessage(), 'products.name');
            if (! $exception instanceof UniqueConstraintViolationException || ! $nameConflict) {
                throw $exception;
            }
            throw ValidationException::withMessages(['name' => 'Ya existe un producto con ese nombre.']);
        }

        if ($imagePath !== null && DB::transactionLevel() > 0) {
            DB::afterRollBack(static fn (): bool => Storage::disk('local')->delete($imagePath));
        }

        if ($imagePath !== null && $previousImagePath !== null) {
            DB::afterCommit(static fn (): bool => Storage::disk('local')->delete($previousImagePath));
        }

        return $saved;
    }

    /** @param array<string, array{stock: int, is_active: bool}> $sizes */
    private function syncSizes(Product $product, User $actor, array $sizes, bool $creating): void
    {
        foreach ($product->sizes()->orderBy('id')->get() as $existing) {
            $key = mb_strtoupper($existing->size);
            if (isset($sizes[$key])) {
                $existing->update(['is_active' => $sizes[$key]['is_active']]);
                unset($sizes[$key]);

                continue;
            }

            if ($existing->stock > 0 || $this->deletion->variantUsed($product, 'product_size_id', $existing)) {
                throw ValidationException::withMessages(['sizes' => "La talla {$existing->size} tiene stock o historial. Puedes conservarla como inactiva."]);
            }

            $existing->delete();
        }

        foreach ($sizes as $label => $row) {
            $quantity = $creating ? $row['stock'] : 0;
            $size = $product->sizes()->create(['size' => (string) $label, 'stock' => $quantity, 'is_active' => $row['is_active']]);
            $this->recordOpeningStock($product, $actor, $quantity, $size);
        }
    }

    /** @param array<string, array{price: string, is_active: bool}> $presentations */
    private function syncPresentations(Product $product, array $presentations): void
    {
        foreach ($product->presentations()->orderBy('id')->get() as $existing) {
            $key = $existing->base_quantity;
            if (isset($presentations[$key])) {
                $existing->update($presentations[$key]);
                unset($presentations[$key]);
            } elseif ($this->deletion->variantUsed($product, 'product_presentation_id', $existing)) {
                $existing->update(['is_active' => false]);
            } else {
                $existing->delete();
            }
        }

        foreach ($presentations as $quantity => $row) {
            $product->presentations()->create($row + ['base_quantity' => $quantity]);
        }
    }

    private function recordOpeningStock(Product $product, User $actor, int $quantity, ?ProductSize $size = null): void
    {
        if ($quantity === 0) {
            return;
        }

        DB::table('inventory_movements')->insert([
            'product_id' => $product->getKey(),
            'product_type' => $product->type->value,
            'product_size_id' => $size?->getKey(),
            'user_id' => $actor->getKey(),
            'type' => 'Entry',
            'quantity' => $quantity,
            'base_quantity' => $quantity,
            'unit' => $product->unit,
            'variant_label' => $size?->size,
            'reason' => 'Stock inicial',
        ]);
    }
}

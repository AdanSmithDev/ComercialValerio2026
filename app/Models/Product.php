<?php

namespace App\Models;

use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\ProductType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property ProductType $type
 * @property ProductStatus $status
 * @property int $category_id
 * @property string $name
 * @property ?string $reference_image_path
 * @property string $unit
 * @property string $stock_base
 * @property string $stock_threshold
 * @property bool $ignore_threshold_until_zero
 * @property int $lock_version
 */
#[Fillable([
    'category_id', 'name', 'type', 'unit', 'description', 'standard_price', 'stock_base',
    'stock_threshold', 'status', 'suspended_by_category', 'wholesale_enabled',
    'wholesale_min_quantity', 'wholesale_price', 'for_order', 'order_type',
    'ignore_threshold_until_zero', 'lock_version',
])]
class Product extends Model
{
    public const string IMAGE_UPLOAD_DIRECTORY = 'product-images';

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(static function (Product $product): void {
            if ($product->isDirty('name')) {
                $product->setAttribute('name_key', self::nameKey($product->name));
            }
        });
    }

    public static function nameKey(string $name): string
    {
        return mb_substr(Category::nameKey($name), 0, 450);
    }

    /** @param Builder<Product> $query */
    #[Scope]
    protected function availableForCatalog(Builder $query): void
    {
        $query->where('status', ProductStatus::Active->value)
            ->whereHas('category', static fn (Builder $category) => $category->whereNull('archived_at')->where('is_active', true));
    }

    /** @param Builder<Product> $query */
    #[Scope]
    protected function withoutArchived(Builder $query): void
    {
        $query->whereRelation('category', 'archived_at', null);
    }

    public function resolveRouteBinding(mixed $value, mixed $field = null): ?self
    {
        return self::query()->withoutArchived()->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    /** @param Builder<Product> $query */
    #[Scope]
    protected function matchingCatalogName(Builder $query, string $search): void
    {
        $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_', '[' => '![']).'%';
        $query->whereRaw("name_key LIKE ? ESCAPE '!'", [$pattern]);
    }

    public function referenceImageUrl(): ?string
    {
        $uploadedPath = $this->uploadedImagePath();
        if ($uploadedPath !== null) {
            return route('products.image', ['product' => $this, 'filename' => basename($uploadedPath)]);
        }

        return $this->reference_image_path === null ? null : asset($this->reference_image_path);
    }

    public function uploadedImagePath(): ?string
    {
        $path = $this->reference_image_path;

        return $path !== null && str_starts_with($path, self::IMAGE_UPLOAD_DIRECTORY.'/') ? $path : null;
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductSize, $this> */
    public function sizes(): HasMany
    {
        return $this->hasMany(ProductSize::class);
    }

    /** @return HasMany<ProductPresentation, $this> */
    public function presentations(): HasMany
    {
        return $this->hasMany(ProductPresentation::class);
    }

    public function stock(): string
    {
        if ($this->type !== ProductType::Clothing) {
            return $this->stock_base;
        }

        if (! $this->relationLoaded('sizes')) {
            return (string) $this->sizes()->sum('stock');
        }

        return (string) $this->sizes->reduce(static fn (int $stock, ProductSize $size): int => $stock + $size->stock, 0);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'type' => ProductType::class,
            'standard_price' => 'decimal:2',
            'stock_base' => 'decimal:4',
            'stock_threshold' => 'decimal:4',
            'status' => ProductStatus::class,
            'suspended_by_category' => 'boolean',
            'wholesale_enabled' => 'boolean',
            'wholesale_price' => 'decimal:2',
            'for_order' => 'boolean',
            'ignore_threshold_until_zero' => 'boolean',
            'lock_version' => 'integer',
        ];
    }
}

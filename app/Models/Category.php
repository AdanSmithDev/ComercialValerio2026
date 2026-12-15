<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property ?string $image_path
 * @property ?Carbon $archived_at
 */
#[Fillable(['name', 'name_key', 'description', 'is_active'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public const string IMAGE_UPLOAD_DIRECTORY = 'category-images';

    public function imageUrl(): ?string
    {
        return $this->image_path === null ? null : route('admin.categories.image', [$this, basename($this->image_path)]);
    }

    /** @param Builder<Category> $query */
    #[Scope]
    protected function withoutArchived(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function resolveRouteBinding(mixed $value, mixed $field = null): ?self
    {
        return self::query()->withoutArchived()->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    public static function nameKey(string $name): string
    {
        $name = Str::squish($name);
        $transliterated = Str::transliterate($name, '');

        return Str::lower($transliterated !== '' ? $transliterated : $name);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'archived_at' => 'datetime'];
    }
}

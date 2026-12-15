<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveCategory
{
    /** @param  array{filename: string, temporaryPath: string}|null  $image */
    public function handle(?Category $category, string $name, ?string $description, ?array $image): void
    {
        $disk = Storage::disk('local');
        $imagePath = $image === null ? null : $disk->putFileAs(
            Category::IMAGE_UPLOAD_DIRECTORY, $image['temporaryPath'], $image['filename'],
        );
        if ($imagePath === false) {
            throw ValidationException::withMessages(['image' => 'No se pudo guardar la imagen.']);
        }

        try {
            $previousImagePath = DB::transaction(static function () use ($category, $name, $description, $imagePath): ?string {
                $current = $category === null
                    ? new Category
                    : Category::query()->whereKey($category->getKey())->lockForUpdate()->firstOrFail();
                $previousImagePath = $current->image_path;
                $current->fill(['name' => $name, 'name_key' => Category::nameKey($name), 'description' => $description]);
                if ($imagePath !== null) {
                    $current->image_path = $imagePath;
                }
                $current->save();

                return $previousImagePath;
            }, 3);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                $disk->delete($imagePath);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => 'Ya existe una categoría con ese nombre.']);
            }

            throw $exception;
        }

        if ($imagePath !== null && DB::transactionLevel() > 0) {
            DB::afterRollBack(static fn (): bool => $disk->delete($imagePath));
        }
        if ($imagePath !== null && $previousImagePath !== null) {
            DB::afterCommit(static fn (): bool => $disk->delete($previousImagePath));
        }
    }
}

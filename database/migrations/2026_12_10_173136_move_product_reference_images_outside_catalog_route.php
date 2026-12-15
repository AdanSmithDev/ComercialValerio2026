<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->moveImagePaths('products/', 'catalog-media/');
    }

    public function down(): void
    {
        $this->moveImagePaths('catalog-media/', 'products/');
    }

    private function moveImagePaths(string $source, string $destination): void
    {
        DB::update(
            'UPDATE products
            SET reference_image_path = ? || substr(reference_image_path, ?)
            WHERE reference_image_path LIKE ?',
            [$destination, strlen($source) + 1, $source.'%'],
        );
    }
};

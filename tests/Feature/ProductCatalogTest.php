<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPresentation;
use App\Models\ProductSize;
use App\Models\User;
use Database\Seeders\ProductReferenceImageSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'Administrator']);
    $this->category = Category::factory()->create();
    $this->fixed = [
        'category_id' => $this->category->id, 'type' => 'Fixed', 'unit' => 'unidad', 'name' => 'Café molido',
        'standard_price' => '5.00', 'stock_initial' => 10, 'stock_threshold' => '2.0000',
    ];
});

test('RF-024 muestra referencias verificadas y filtra productos pendientes de imagen', function (): void {
    expect(file_exists(public_path('products')))->toBeFalse();

    $known = Product::factory()->for($this->category)->create(['name' => 'Paraguas estándar']);
    $pending = Product::factory()->for($this->category)->create(['name' => 'Mochila con modelo por confirmar']);
    $existing = Product::factory()->for($this->category)->create(['name' => 'Plato porcelana blanco']);
    $existing->forceFill(['reference_image_path' => 'catalog-media/references/imagen-propia.jpg'])->save();

    $this->seed(ProductReferenceImageSeeder::class);
    $this->seed(ProductReferenceImageSeeder::class);
    expect($known->refresh()->reference_image_path)->toBe('catalog-media/references/paraguas.jpg')
        ->and($pending->refresh()->reference_image_path)->toBeNull()
        ->and($existing->refresh()->reference_image_path)->toBe('catalog-media/references/imagen-propia.jpg');

    $this->actingAs($this->admin);
    $this->get(route('products.index', ['image' => 'pending']))
        ->assertOk()->assertSeeText($pending->name)->assertDontSeeText($known->name);
    $this->get(route('products.index', ['image' => 'assigned']))
        ->assertOk()->assertSee('catalog-media/references/paraguas.jpg')->assertDontSeeText($pending->name);
    $this->get(route('products.show', $known))->assertOk()->assertSeeText('Imagen referencial');
    $this->get(route('sales.create'))->assertOk()->assertViewHas('products', static function (array $products) use ($known): bool {
        $item = collect($products)->firstWhere('id', $known->id);

        return ($item['referenceImage'] ?? null) === $known->referenceImageUrl();
    });
});

test('RF-017 creates fixed goods and posts a traceable opening movement', function (): void {
    $this->actingAs($this->admin)->get(route('admin.products.create', ['type' => 'Fixed']))->assertOk();
    $this->post(route('admin.products.store'), array_replace($this->fixed, ['unit' => 'fr']))->assertRedirect();
    $product = Product::query()->sole();
    expect($product->stock())->toBe('10.0000')->and($product->unit)->toBe('fr')->and($product->status->value)->toBe('Active');
    $this->get(route('products.index'))->assertOk()->assertSeeText('Stock')->assertSeeText('10 unidades');
    $this->get(route('products.show', $product))->assertOk()->assertSeeText('10 unidades');
    $this->get(route('inventory.index'))->assertOk()->assertSeeText('10 unidades');
    $this->assertDatabaseHas('inventory_movements', [
        'product_id' => $product->id, 'type' => 'Entry', 'quantity' => 10, 'user_id' => $this->admin->id,
    ]);
    $this->post(route('admin.products.store'), array_replace($this->fixed, ['name' => 'cafe   MOLIDO']))
        ->assertSessionHasErrors('name');
    $this->post(route('admin.products.store'), array_replace($this->fixed, ['name' => 'Otro', 'stock_initial' => -1]))
        ->assertSessionHasErrors('stock_initial');
    $this->assertDatabaseCount('products', 1);
});

test('RF-023 excludes archived categories from active screens and keeps their inventory history', function (): void {
    $this->actingAs($this->admin)->post(route('admin.products.store'), $this->fixed)->assertRedirect();
    $product = Product::query()->sole();
    $this->category->forceFill(['archived_at' => now()])->save();
    $regular = Product::factory()->create();

    $this->get(route('admin.categories.index'))->assertOk()->assertDontSeeText($this->category->name);
    $this->get(route('admin.categories.edit', $this->category))->assertNotFound();
    foreach (['products.index', 'admin.products.index', 'inventory.index'] as $screen) {
        $this->get(route($screen))->assertOk()->assertDontSeeText($product->name)->assertSeeText($regular->name);
    }

    $this->get(route('products.show', $product))->assertNotFound();
    $this->get(route('admin.products.edit', $product))->assertNotFound();
    $this->get(route('inventory.entries.create', $product))->assertNotFound();
    $this->get(route('sales.create'))->assertOk()->assertViewHas('products', static fn (array $products): bool => array_column($products, 'id') === [$regular->id]);
    $this->get(route('admin.inventory.movements.index'))->assertOk()->assertSeeText($product->name);
    $this->assertModelExists($product)->assertDatabaseHas('inventory_movements', ['product_id' => $product->id]);
});

test('RF-017, RF-020 y RF-024 guardan, muestran y reemplazan la imagen del producto', function (): void {
    $disk = Storage::fake('local');
    $initial = new UploadedFile(public_path('catalog-media/references/polo-algodon.jpg'), 'foto.jpg', null, null, true);

    $this->actingAs($this->admin)
        ->post(route('admin.products.store'), $this->fixed + ['image' => $initial])->assertRedirect();
    $product = Product::query()->sole();
    $initialPath = $product->uploadedImagePath();
    $initialUrl = $product->referenceImageUrl();
    $disk->assertExists($initialPath);
    $this->get(route('products.show', $product))->assertOk()->assertSee($initialUrl);
    $this->get($initialUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg')
        ->assertStreamedContent($initial->getContent());

    $edit = [
        'category_id' => $product->category_id, 'name' => $product->name,
        'standard_price' => '5.50', 'stock_threshold' => 2, 'lock_version' => $product->lock_version,
    ];
    $this->put(route('admin.products.update', $product), $edit)->assertRedirectToRoute('products.show', $product);
    expect($product->refresh()->uploadedImagePath())->toBe($initialPath);

    $replacement = new UploadedFile(public_path('brand/yape-logo.png'), 'foto-nueva.png', null, null, true);
    $this->put(route('admin.products.update', $product), array_replace($edit, [
        'lock_version' => $product->lock_version, 'image' => $replacement,
    ]))->assertRedirectToRoute('products.show', $product);
    $product->refresh();
    $replacementUrl = $product->referenceImageUrl();
    expect($replacementUrl)->not->toBe($initialUrl);
    $disk->assertMissing($initialPath);
    $disk->assertExists($product->uploadedImagePath());

    $this->actingAs(User::factory()->create(['role' => 'Employee']));
    $this->get($replacementUrl)->assertOk()->assertHeader('Content-Type', 'image/png')
        ->assertStreamedContent($replacement->getContent());
    $this->get($initialUrl)->assertNotFound();
    $product->update(['status' => 'InactiveManual']);
    $this->get($replacementUrl)->assertNotFound();
});

test('RF-020 conserva la imagen anterior cuando el archivo o la edición no son válidos', function (): void {
    $disk = Storage::fake('local');
    $this->actingAs($this->admin)->post(route('admin.products.store'), $this->fixed + [
        'image' => new UploadedFile(public_path('brand/yape-logo.png'), 'original.png', null, null, true),
    ])->assertRedirect();
    $product = Product::query()->sole();
    $path = $product->uploadedImagePath();
    $edit = [
        'category_id' => $product->category_id, 'name' => $product->name,
        'standard_price' => '5.50', 'stock_threshold' => 2, 'lock_version' => $product->lock_version,
    ];

    $textFile = UploadedFile::fake()->createWithContent('falso.txt', 'Esto no es una imagen.');
    $disguisedFile = new UploadedFile($textFile->getPathname(), 'falso.jpg', 'image/jpeg', null, true);
    $this->put(route('admin.products.update', $product), $edit + ['image' => $disguisedFile])->assertSessionHasErrors('image');
    $this->put(route('admin.products.update', $product), $edit + [
        'image' => UploadedFile::fake()->create('grande.jpg', 5121, 'image/jpeg'),
    ])->assertSessionHasErrors(['image' => 'La imagen admite hasta 5 MB.']);
    $this->put(route('admin.products.update', $product), array_replace($edit, [
        'lock_version' => $product->lock_version + 1,
        'image' => new UploadedFile(public_path('brand/yape-logo.png'), 'edicion.png', null, null, true),
    ]))->assertSessionHasErrors('lock_version');

    expect($product->refresh()->uploadedImagePath())->toBe($path)
        ->and($disk->allFiles(Product::IMAGE_UPLOAD_DIRECTORY))->toBe([$path]);
});

test('RF-018 creates and details clothing with exact stock and unique sizes', function (): void {
    $attributes = array_replace($this->fixed, ['type' => 'Clothing', 'name' => 'Camisa']);
    unset($attributes['stock_initial']);
    $attributes['sizes'] = [
        ['size' => 'm', 'stock' => 2, 'is_active' => 1],
        ['size' => 'L', 'stock' => 3, 'is_active' => 1],
    ];
    $this->actingAs($this->admin)->post(route('admin.products.store'), $attributes)->assertRedirect();
    $product = Product::query()->sole();
    expect($product->stock())->toBe('5');
    $this->assertDatabaseCount('inventory_movements', 2);
    $this->get(route('products.show', $product))->assertOk()->assertSeeText('Stock total')->assertSeeText('5 unidades');
    $attributes['name'] = 'Abrigo';
    $attributes['sizes'][1]['size'] = 'M';
    $this->post(route('admin.products.store'), $attributes)->assertSessionHasErrors('sizes');
    $this->assertDatabaseCount('products', 1);
});

test('RF-019 and RF-022 persist fractions and reject equivalent or invalid presentations', function (): void {
    $data = [
        'name' => 'Aceite a granel', 'type' => 'Fractional', 'unit' => 'litro', 'category_id' => $this->category->id, 'stock_threshold' => '0',
        'presentations' => [
            ['base_quantity' => '0.25', 'price' => '3.25', 'is_active' => 1],
            ['base_quantity' => '0.5000', 'price' => '6.00', 'is_active' => 1],
        ],
    ];
    $this->actingAs($this->admin)->post(route('admin.products.store'), $data)->assertRedirect();
    $product = Product::query()->sole();
    expect($product->standard_price)->toBeNull()->and($product->stock())->toBe('0.0000');
    $this->assertDatabaseHas('product_presentations', ['product_id' => $product->id, 'base_quantity' => '0.25', 'price' => '3.25']);
    $this->get(route('products.show', $product))->assertOk()->assertSeeText('0,25 L')->assertSeeText('S/ 3.25');

    unset($data['type'], $data['unit']);
    $data['lock_version'] = $product->lock_version;
    $data['presentations'][1]['base_quantity'] = '0.2500';
    $this->put(route('admin.products.update', $product), $data)->assertSessionHasErrors('presentations');
    $data['presentations'] = [['base_quantity' => '0.25', 'price' => '3.00', 'is_active' => 0]];
    $this->put(route('admin.products.update', $product), $data)->assertSessionHasErrors('presentations');
    $data['presentations'][0]['is_active'] = 1;
    $this->put(route('admin.products.update', $product), $data)->assertRedirectToRoute('products.show', $product);
    $this->assertDatabaseCount('product_presentations', 1);
    $this->assertDatabaseHas('product_presentations', ['product_id' => $product->id, 'price' => '3.00']);
});

test('RF-020 keeps stock and type immutable, applies wholesale rules and rejects stale edits', function (): void {
    $product = Product::factory()->for($this->category)->create()->refresh();
    $this->actingAs($this->admin)->get(route('admin.products.edit', $product))->assertOk();
    $data = [
        'category_id' => $this->category->id, 'name' => 'Arroz', 'lock_version' => $product->lock_version,
        'standard_price' => '8.15', 'stock_threshold' => '2', 'wholesale_enabled' => 1,
        'wholesale_min_quantity' => 3, 'wholesale_price' => '7.50', 'for_order' => 1, 'order_type' => 'Delivery',
    ];
    $this->put(route('admin.products.update', $product), $data + ['type' => 'Fractional', 'stock_initial' => 500])
        ->assertSessionHasErrors(['type', 'stock_initial']);
    $this->put(route('admin.products.update', $product), array_replace($data, ['wholesale_price' => '8.15']))
        ->assertSessionHasErrors('wholesale_price');
    $this->put(route('admin.products.update', $product), $data)->assertRedirectToRoute('products.show', $product);
    expect($product->refresh()->type->value)->toBe('Fixed')->and($product->stock())->toBe('10.0000')
        ->and($product->wholesale_price)->toBe('7.50');
    $this->put(route('admin.products.update', $product), $data)->assertSessionHasErrors('lock_version');
    $this->assertDatabaseCount('inventory_movements', 0);
});

test('RF-021 preserves stocked sizes and adds new sizes with zero stock', function (): void {
    $stocked = ProductSize::factory()->create(['stock' => 3, 'size' => 'M']);
    $product = Product::query()->sole();
    $empty = ProductSize::factory()->create(['product_id' => $product->id, 'size' => 'S']);
    $this->actingAs($this->admin);
    $data = ['name' => 'Chompa', 'category_id' => $product->category_id, 'stock_threshold' => 0, 'standard_price' => 9, 'lock_version' => $product->lock_version];
    $this->put(route('admin.products.update', $product), $data + ['sizes' => [['size' => 'XL', 'is_active' => 1]]])
        ->assertSessionHasErrors('sizes');
    $this->put(route('admin.products.update', $product), $data + ['sizes' => [['size' => 'M', 'is_active' => 1], ['size' => 'XL', 'is_active' => 1]]])
        ->assertRedirectToRoute('products.show', $product);
    $this->assertModelMissing($empty)->assertModelExists($stocked);
    $this->assertDatabaseHas('product_sizes', ['product_id' => $product->id, 'size' => 'XL', 'stock' => 0]);
});

test('RF-023 and RF-024 combine name, category and modality with read-only employee access', function (): void {
    $current = Product::factory()->for($this->category)->create(['name' => 'Café orgánico']);
    Product::factory()->for($this->category)->create(['name' => 'Té verde']);
    Product::factory()->create(['name' => 'Café de otro catálogo']);
    Product::factory()->for($this->category)->create(['name' => 'Café oculto', 'status' => 'InactiveManual']);
    $this->actingAs(User::factory()->create())
        ->get(route('products.index', ['q' => 'CAFE', 'category' => $this->category->id, 'type' => 'Fixed']))
        ->assertOk()->assertSeeText('Café orgánico')->assertDontSeeText('Té verde')
        ->assertDontSeeText('Café de otro catálogo')->assertDontSeeText('Café oculto');
    $this->get(route('products.show', $current))->assertOk()->assertDontSeeText('Editar producto');
    $this->get(route('admin.products.create'))->assertForbidden();
    $this->delete(route('admin.products.destroy', $current))->assertForbidden();
});

test('RF-025 changes product availability and preserves stock and manual variant choice', function (): void {
    $size = ProductSize::factory()->create(['stock' => 4]);
    $product = Product::query()->sole();
    $this->actingAs($this->admin);
    $this->get(route('admin.products.status.confirm', $product))->assertOk()->assertSeeText('Desactivar producto');
    $this->patch(route('admin.products.status', $product), ['is_active' => 0, 'lock_version' => $product->lock_version])
        ->assertRedirectToRoute('admin.products.index');
    expect($size->refresh()->is_active)->toBeFalse()->and($size->stock)->toBe(4);
    $product->category()->update(['is_active' => false]);
    $this->patch(route('admin.products.status', $product), ['is_active' => 1, 'lock_version' => $product->refresh()->lock_version])
        ->assertRedirectToRoute('admin.products.index');
    expect($product->refresh()->status->value)->toBe('Active')->and($product->category->is_active)->toBeTrue()
        ->and($size->refresh()->is_active)->toBeFalse();
});

test('RF-026 CU-26 protects product history and deletes an unused product with its variants', function (): void {
    $presentation = ProductPresentation::factory()->create();
    $unused = Product::query()->sole();
    $this->actingAs($this->admin)->post(route('admin.products.store'), $this->fixed)->assertRedirect();
    $used = Product::query()->where('name', $this->fixed['name'])->sole();
    $this->get(route('admin.products.delete.confirm', $used))->assertOk()->assertSeeText('Movimientos de inventario');
    $this->delete(route('admin.products.destroy', $used))->assertSessionHasErrors('product');
    $this->assertModelExists($used);
    $this->get(route('admin.products.delete.confirm', $unused))->assertOk()->assertSeeText('La eliminación');
    $this->delete(route('admin.products.destroy', $unused))->assertRedirectToRoute('admin.products.index');
    $this->assertModelMissing($unused)->assertModelMissing($presentation);
});

test('BR-022 and BR-051 apply threshold when saving and give manual deactivation precedence', function (): void {
    $this->actingAs($this->admin)->post(route('admin.products.store'), array_replace($this->fixed, ['stock_initial' => 1]))
        ->assertRedirect();
    $product = Product::query()->sole();
    expect($product->status->value)->toBe('InactiveThreshold');
    $this->assertDatabaseHas('stock_alerts', ['product_id' => $product->id, 'processed_at' => null]);
    $this->patch(route('admin.products.status', $product), ['is_active' => 0, 'lock_version' => $product->lock_version])->assertRedirect();
    $this->put(route('admin.products.update', $product), [
        'category_id' => $this->category->id, 'name' => $product->name, 'standard_price' => 5,
        'stock_threshold' => 0, 'lock_version' => $product->refresh()->lock_version,
    ])->assertRedirect();
    expect($product->refresh()->status->value)->toBe('InactiveManual');
});

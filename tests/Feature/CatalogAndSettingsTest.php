<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\SystemParameter;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

test('RF-014 and RF-015 create and edit categories with unique names', function (): void {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));

    $this->get('/admin/categories/create')->assertOk();
    $this->post('/admin/categories', ['name' => 'Víveres'])->assertRedirect('/admin/categories');
    $category = Category::query()->sole();
    expect($category->is_active)->toBeTrue();

    $this->get("/admin/categories/{$category->id}/edit")->assertOk()->assertSee('Víveres');
    $this->post('/admin/categories', ['name' => '  viveres  '])->assertSessionHasErrors('name');
    $this->put("/admin/categories/{$category->id}", ['name' => 'Alimentos', 'description' => 'Consumo diario'])
        ->assertRedirect('/admin/categories');
    $this->get('/admin/categories?q=ALIM')->assertOk()->assertSee('Alimentos')->assertSee('Consumo diario');
});

test('RF-014 and RF-015 save, retain and replace the optional category image', function (): void {
    $disk = Storage::fake('local');
    $administrator = User::factory()->create(['role' => 'Administrator']);
    $initial = new UploadedFile(public_path('catalog-media/references/polo-algodon.jpg'), 'categoria.jpg', null, null, true);
    $replacement = new UploadedFile(public_path('brand/yape-logo.png'), 'nueva.png', null, null, true);

    $this->actingAs($administrator)->post(route('admin.categories.store'), ['name' => 'Víveres', 'image' => $initial])
        ->assertRedirectToRoute('admin.categories.index');

    $category = Category::query()->sole();
    $originalPath = $category->image_path;
    $originalUrl = $category->imageUrl();
    $editUrl = route('admin.categories.edit', $category);
    $updateUrl = route('admin.categories.update', $category);
    $disk->assertExists($originalPath);
    $this->get($originalUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $this->get($editUrl)->assertOk()->assertSee('Cambiar imagen')->assertSee($originalUrl);
    $this->get(route('admin.categories.index'))->assertOk()->assertSee($originalUrl);

    $this->post(route('admin.categories.store'), ['name' => 'Viveres', 'image' => $replacement])
        ->assertSessionHasErrors('name');
    expect($disk->allFiles(Category::IMAGE_UPLOAD_DIRECTORY))->toBe([$originalPath]);

    $this->put($updateUrl, ['name' => 'Alimentos', 'image' => UploadedFile::fake()->create('archivo.pdf')])
        ->assertSessionHasErrors('image');
    $this->put($updateUrl, ['name' => 'Alimentos'])->assertRedirectToRoute('admin.categories.index');
    expect($category->refresh()->image_path)->toBe($originalPath);

    $this->put($updateUrl, ['name' => 'Alimentos', 'image' => $replacement])
        ->assertRedirectToRoute('admin.categories.index');
    $newPath = $category->refresh()->image_path;
    $newUrl = $category->imageUrl();
    $disk->assertMissing($originalPath)->assertExists($newPath);
    $this->get($originalUrl)->assertNotFound();
    $this->get($newUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->actingAs(User::factory()->create())->get($newUrl)->assertForbidden();

    $this->actingAs($administrator)->delete(route('admin.categories.destroy', $category))
        ->assertRedirectToRoute('admin.categories.index');
    $disk->assertMissing($newPath);
});

test('RF-016 reactivates only products suspended with their category when requested', function (): void {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $category = Category::factory()->create();
    $available = Product::factory()->for($category)->create();
    $disabled = Product::factory()->for($category)->create(['status' => 'InactiveManual']);
    $low = Product::factory()->for($category)->create(['status' => 'InactiveThreshold', 'stock_base' => '0']);
    $url = "/admin/categories/{$category->id}/status";

    $this->get($url)->assertOk()->assertSee('Desactivar categoría');
    $this->patch($url, ['is_active' => '0'])->assertRedirect('/admin/categories');
    expect($category->refresh()->is_active)->toBeFalse()
        ->and($available->refresh()->status->value)->toBe('InactiveManual');
    $this->patch($url, ['is_active' => '1'])->assertRedirect('/admin/categories');
    expect($available->refresh()->status->value)->toBe('InactiveManual');

    $this->patch($url, ['is_active' => '0'])->assertRedirect('/admin/categories');
    $this->patch($url, ['is_active' => '1', 'reactivate_products' => '1'])->assertRedirect('/admin/categories');
    expect($category->refresh()->is_active)->toBeTrue()
        ->and($available->refresh()->status->value)->toBe('Active')
        ->and($disabled->refresh()->status->value)->toBe('InactiveManual')
        ->and($low->refresh()->status->value)->toBe('InactiveThreshold');
});

test('RF-026 CU-17 protects categories with products from deletion', function (): void {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $inUse = Category::factory()->create();
    Product::factory()->for($inUse)->create();
    $empty = Category::factory()->create();

    $this->delete("/admin/categories/{$inUse->id}")->assertSessionHasErrors('category');
    $this->get("/admin/categories/{$empty->id}/delete")->assertOk()->assertSee('Eliminar categoría');
    $this->delete("/admin/categories/{$empty->id}")->assertRedirect('/admin/categories');
    $this->assertModelExists($inUse)->assertModelMissing($empty);
});

test('RF-045 applies only predefined valid settings and records the administrator', function (): void {
    $administrator = User::factory()->create(['role' => 'Administrator']);
    $this->actingAs($administrator)->get('/admin/settings')->assertOk()->assertSee('Cargo de reparto');
    $values = [
        'LOGIN_MAX_ATTEMPTS' => '4', 'LOGIN_LOCK_MINUTES' => '7', 'DELIVERY_FEE' => '2.50',
        'GAS_VOUCHER_DISCOUNT' => '1.25', 'SPECIAL_ORDER_MIN_YARNS' => '12',
    ];
    $this->put('/admin/settings', ['values' => $values + ['UNKNOWN' => '1']])->assertSessionHasErrors('values');
    $this->put('/admin/settings', ['values' => array_replace($values, ['LOGIN_LOCK_MINUTES' => '0'])])
        ->assertSessionHasErrors('values.LOGIN_LOCK_MINUTES');
    expect(SystemParameter::positiveInteger('LOGIN_MAX_ATTEMPTS', 3))->toBe(3);

    $this->put('/admin/settings', ['values' => $values])->assertRedirect('/admin/settings');
    expect(SystemParameter::positiveInteger('LOGIN_MAX_ATTEMPTS', 3))->toBe(4)
        ->and(SystemParameter::query()->where('key', 'DELIVERY_FEE')->value('value'))->toBe('2.50')
        ->and(SystemParameter::query()->where('key', 'DELIVERY_FEE')->value('updated_by'))->toBe($administrator->id)
        ->and(SystemParameter::query()->count())->toBe(5);
});

test('BR-043 and RF-045 prevent employees from changing categories or settings', function (): void {
    $this->actingAs(User::factory()->create());
    $this->post('/admin/categories', ['name' => 'Víveres'])->assertForbidden();
    $this->put('/admin/settings', ['values' => []])->assertForbidden();
});

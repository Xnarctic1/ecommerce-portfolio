<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('an administrator can save gallery photos without replacing the cover', function () {
    $disk = Storage::fake('public');
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $product = Product::create([
        'name' => 'Watch',
        'price' => 100,
        'stock' => 5,
        'image' => 'products/cover.jpg',
    ]);

    Livewire::test('pages::admin.edit-product', ['product' => $product->refresh()])
        ->set('galleryImages', [
            UploadedFile::fake()->image('side.jpg', 1200, 800),
            UploadedFile::fake()->image('detail.webp', 400, 400),
        ])
        ->call('save')
        ->assertHasNoErrors();

    $product->refresh();
    expect($product->image)->toBe('products/cover.jpg')
        ->and($product->images)->toHaveCount(2);

    foreach ($product->images as $image) {
        $disk->assertExists($image->path);
        $info = getimagesize($disk->path($image->path));
        expect($info['mime'])->toBe('image/webp')
            ->and(max($info[0], $info[1]))->toBeLessThanOrEqual(900);
    }
});

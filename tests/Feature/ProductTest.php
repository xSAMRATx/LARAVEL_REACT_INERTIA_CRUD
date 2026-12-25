<?php

use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Workflow: guest is sent to login -> logged-in user lists products ->
| creates -> validation rejects bad data -> edits -> deletes.
*/

test('guests cannot access product pages', function () {
    $product = Product::create(['name' => 'Keyboard', 'price' => 1500]);

    $this->get('/products')->assertRedirect('/login');
    $this->get('/products/create')->assertRedirect('/login');
    $this->post('/products', ['name' => 'Mouse', 'price' => 500])->assertRedirect('/login');
    $this->get("/products/{$product->id}/edit")->assertRedirect('/login');
    $this->put("/products/{$product->id}", ['name' => 'X', 'price' => 1])->assertRedirect('/login');
    $this->delete("/products/{$product->id}")->assertRedirect('/login');

    $this->assertDatabaseCount('products', 1);
});

test('authenticated user can list products', function () {
    $user = User::factory()->create();
    Product::create(['name' => 'Keyboard', 'price' => 1500, 'description' => 'Mechanical']);
    Product::create(['name' => 'Mouse', 'price' => 500]);

    $this->actingAs($user)->get('/products')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Index')
            ->has('products', 2)
            ->where('products.0.name', 'Keyboard')
            ->where('products.1.name', 'Mouse'));
});

test('authenticated user can open create and edit pages', function () {
    $user = User::factory()->create();
    $product = Product::create(['name' => 'Keyboard', 'price' => 1500]);

    $this->actingAs($user)->get('/products/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Products/Create'));

    $this->actingAs($user)->get("/products/{$product->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Edit')
            ->where('product.id', $product->id)
            ->where('product.name', 'Keyboard'));
});

test('authenticated user can create a product', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/products', [
        'name' => 'Monitor',
        'price' => 12500.50,
        'description' => '24 inch IPS',
    ])->assertRedirect(route('products.index'))
        ->assertSessionHas('message');

    $this->assertDatabaseHas('products', [
        'name' => 'Monitor',
        'price' => 12500.50,
        'description' => '24 inch IPS',
    ]);
});

test('product creation validates name and price', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/products', ['price' => 'not-a-price'])
        ->assertSessionHasErrors(['name', 'price']);

    $this->actingAs($user)->post('/products', ['name' => 'Free?', 'price' => -10])
        ->assertSessionHasErrors('price');

    $this->assertDatabaseCount('products', 0);
});

test('authenticated user can update a product', function () {
    $user = User::factory()->create();
    $product = Product::create(['name' => 'Keyboard', 'price' => 1500]);

    $this->actingAs($user)->put("/products/{$product->id}", [
        'name' => 'Keyboard Pro',
        'price' => 2000,
        'description' => 'Updated',
    ])->assertRedirect(route('products.index'));

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'name' => 'Keyboard Pro',
        'price' => 2000,
        'description' => 'Updated',
    ]);
});

test('product update validates input and keeps old data on failure', function () {
    $user = User::factory()->create();
    $product = Product::create(['name' => 'Keyboard', 'price' => 1500]);

    $this->actingAs($user)->put("/products/{$product->id}", ['name' => '', 'price' => -1])
        ->assertSessionHasErrors(['name', 'price']);

    $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Keyboard']);
});

test('authenticated user can delete a product', function () {
    $user = User::factory()->create();
    $product = Product::create(['name' => 'Keyboard', 'price' => 1500]);

    $this->actingAs($user)->delete("/products/{$product->id}")
        ->assertRedirect(route('products.index'));

    $this->assertDatabaseMissing('products', ['id' => $product->id]);
});

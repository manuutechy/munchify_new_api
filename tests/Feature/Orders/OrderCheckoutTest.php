<?php

use App\Modules\Catalogue\Models\Campus;
use App\Modules\Catalogue\Models\Product;
use App\Modules\Modules\Models\Module;
use App\Modules\Orders\Models\Order;
use App\Modules\Users\Models\User;
use App\Modules\Users\Models\Address;
use App\Modules\Vendors\Models\Vendor;
use App\Modules\Payments\Models\PromoCode;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // 1. Create default user
    $this->user = User::create([
        'name' => 'Test Customer',
        'phone' => '0712345678',
        'email' => 'customer@example.com',
        'wallet_balance' => 1000.00,
        'is_active' => true,
        'is_verified' => true,
    ]);

    // 2. Create campus
    $this->campus = Campus::create([
        'name' => 'Main Campus',
        'slug' => 'main-campus',
        'city' => 'Nairobi',
        'latitude' => -1.2921,
        'longitude' => 36.8219,
    ]);

    // 3. Create module
    $this->module = Module::create([
        'name' => 'Food Verticals',
        'slug' => 'food',
        'is_active' => true,
    ]);

    // 4. Create vendor
    $this->vendor = Vendor::create([
        'user_id' => $this->user->id,
        'campus_id' => $this->campus->id,
        'module_id' => $this->module->id,
        'name' => 'Campus Diner',
        'slug' => 'campus-diner',
        'phone' => '0788776655',
        'address' => 'Student Center, Ground Floor',
        'latitude' => -1.2925,
        'longitude' => 36.8222,
        'status' => 'active',
        'prep_time_minutes' => 20,
    ]);

    // 5. Create address
    $this->address = Address::create([
        'user_id' => $this->user->id,
        'label' => 'Hostel Room A12',
        'latitude' => -1.2910,
        'longitude' => 36.8205,
        'is_default' => true,
    ]);

    // 6. Create category and products
    $this->category = $this->vendor->categories()->create([
        'name' => 'Burgers',
        'sort_order' => 1,
    ]);

    $this->product = Product::create([
        'vendor_id' => $this->vendor->id,
        'category_id' => $this->category->id,
        'name' => 'Cheeseburger',
        'price' => 350.00,
        'is_available' => true,
    ]);
});

it('places an order successfully and calculates correct pricing', function () {
    $response = $this->actingAs($this->user)
        ->postJson('/api/v1/orders', [
            'vendor_id' => $this->vendor->id,
            'address_id' => $this->address->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2,
                ]
            ],
            'payment_method' => 'wallet',
        ]);

    $response->assertStatus(201);
    $response->assertJson([
        'success' => true,
        'message' => 'Order placed successfully.'
    ]);

    $order = Order::first();
    expect($order->subtotal)->toEqual(700.00); // 350 * 2
    expect($order->total_amount)->toBeGreaterThan(700.00); // Subtotal + delivery fee
});

it('applies flat promo code successfully', function () {
    // Create flat discount promo code
    $promo = PromoCode::create([
        'code' => 'MUNCH100',
        'type' => 'flat',
        'value' => 100.00,
        'min_order_amount' => 500.00,
        'valid_from' => now()->subDay(),
        'valid_until' => now()->addDay(),
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->user)
        ->postJson('/api/v1/orders', [
            'vendor_id' => $this->vendor->id,
            'address_id' => $this->address->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2,
                ]
            ],
            'payment_method' => 'wallet',
            'promo_code' => 'MUNCH100',
        ]);

    $response->assertStatus(201);
    
    $order = Order::first();
    expect($order->discount_amount)->toEqual(100.00);
    expect($order->total_amount)->toEqual((700.00 + $order->delivery_fee) - 100.00);
});

it('pays for order successfully using wallet balance', function () {
    // 1. Create order
    $response = $this->actingAs($this->user)
        ->postJson('/api/v1/orders', [
            'vendor_id' => $this->vendor->id,
            'address_id' => $this->address->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 1,
                ]
            ],
            'payment_method' => 'wallet',
        ]);

    $orderId = $response->json('data.id');
    $totalAmount = $response->json('data.total_amount');

    // 2. Pay using wallet
    $payResponse = $this->actingAs($this->user)
        ->postJson('/api/v1/payments/wallet/pay', [
            'order_id' => $orderId,
        ]);

    $payResponse->assertStatus(200);
    $payResponse->assertJson(['success' => true]);

    $order = Order::find($orderId);
    expect($order->payment_status)->toEqual('paid');
    expect($order->status)->toEqual('confirmed');

    // Refresh user balance check
    $this->user->refresh();
    expect($this->user->wallet_balance)->toEqual(1000.00 - $totalAmount);
});

<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Grn;
use App\Models\GrnItem;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductionOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Waste;
use App\Models\WasteItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * Seed a public demo account and a coherent inventory dataset.
     *
     * The demo password must be supplied through DEMO_USER_PASSWORD so the
     * deployed demo can be rotated without changing the codebase. Running
     * this seeder more than once updates the same demo records instead of
     * creating duplicates.
     */
    public function run(): void
    {
        $password = env('DEMO_USER_PASSWORD');

        if (! $password) {
            return;
        }

        DB::transaction(function () use ($password): void {
            $demoUser = User::updateOrCreate(
                ['email' => env('DEMO_USER_EMAIL', 'demo@inventory.test')],
                [
                    'fname' => 'Demo',
                    'lname' => 'User',
                    'phone' => '01000000001',
                    'address' => 'Demo environment',
                    'profile_image' => null,
                    'password' => Hash::make($password),
                    'role' => 'admin',
                ]
            );

            $units = [];
            foreach ([
                'Kilogram' => 'Weight measured in kilograms',
                'Piece' => 'Individual countable unit',
                'Liter' => 'Volume measured in liters',
            ] as $name => $description) {
                $units[$name] = Unit::updateOrCreate(
                    ['name' => $name],
                    ['description' => $description]
                );
            }

            $categories = [];
            foreach ([
                'Raw Materials' => 'Ingredients used in production',
                'Packaging' => 'Boxes and packaging materials',
                'Finished Products' => 'Products ready for sale',
            ] as $name => $description) {
                $categories[$name] = Category::updateOrCreate(
                    ['name' => $name],
                    ['description' => $description]
                );
            }

            $suppliers = [];
            foreach ([
                ['Demo', 'Supplier', 'supplier@demo.test', '01000000002', 'Demo supplier address'],
                ['Fresh', 'Foods', 'fresh-foods@demo.test', '01000000003', 'Demo food supplier'],
                ['Pack', 'Pro', 'pack-pro@demo.test', '01000000004', 'Demo packaging supplier'],
            ] as [$firstName, $lastName, $email, $phone, $address]) {
                $suppliers[$email] = Supplier::updateOrCreate(
                    ['email' => $email],
                    [
                        'fname' => $firstName,
                        'lname' => $lastName,
                        'phone' => $phone,
                        'address' => $address,
                    ]
                );
            }

            /*
             * quantity is the opening batch quantity. final_quantity and
             * remaining_quantity reflect the production, sales, waste, and
             * stock-count records seeded below.
             */
            $itemData = [
                'Flour' => ['Demo raw material for production recipes', 'Raw Materials', 'Kilogram', 'raw', 100, 94, 94, 18.50, '2026-12-01 09:00:00'],
                'Sugar' => ['Demo raw material for production recipes', 'Raw Materials', 'Kilogram', 'raw', 60, 58, 58, 32.00, '2026-12-02 09:00:00'],
                'Cocoa Powder' => ['Demo ingredient for chocolate products', 'Raw Materials', 'Kilogram', 'raw', 20, 20, 20, 120.00, '2026-12-03 09:00:00'],
                'Milk' => ['Demo dairy ingredient', 'Raw Materials', 'Liter', 'raw', 30, 30, 30, 28.00, '2026-12-03 10:00:00'],
                'Butter' => ['Demo dairy ingredient', 'Raw Materials', 'Kilogram', 'raw', 25, 25, 25, 180.00, '2026-12-03 11:00:00'],
                'Packaging Box' => ['Demo packaging material', 'Packaging', 'Piece', 'raw', 250, 238, 238, 4.25, '2026-12-04 09:00:00'],
                'Demo Cake' => ['Demo finished product ready for sale', 'Finished Products', 'Piece', 'finished', 40, 45, 35, 55.00, '2026-12-05 09:00:00'],
                'Chocolate Cake' => ['Demo finished chocolate product', 'Finished Products', 'Piece', 'finished', 30, 26, 26, 70.00, '2026-12-05 10:00:00'],
                'Croissant' => ['Demo finished bakery product', 'Finished Products', 'Piece', 'finished', 80, 70, 70, 22.00, '2026-12-05 11:00:00'],
            ];

            $items = [];
            $batches = [];

            foreach ($itemData as $name => [$description, $category, $unit, $type, $quantity, $finalQuantity, $remainingQuantity, $unitCost, $receivedAt]) {
                $item = Item::updateOrCreate(
                    ['name' => $name],
                    [
                        'description' => $description,
                        'category_id' => $categories[$category]->id,
                        'unit_id' => $units[$unit]->id,
                        'type' => $type,
                    ]
                );

                $items[$name] = $item;

                Inventory::updateOrCreate(
                    ['item_id' => $item->id],
                    ['quantity' => $finalQuantity]
                );

                $batch = InventoryBatch::updateOrCreate(
                    [
                        'item_id' => $item->id,
                        'received_at' => $receivedAt,
                        'unit_cost' => $unitCost,
                    ],
                    [
                        'quantity' => $quantity,
                        'remaining_quantity' => $remainingQuantity,
                    ]
                );

                $batches[$name] = $batch;

                StockMovement::updateOrCreate(
                    [
                        'item_id' => $item->id,
                        'type' => 'purchase',
                        'reference_type' => InventoryBatch::class,
                        'reference_id' => $batch->id,
                    ],
                    [
                        'quantity' => $quantity,
                        'before_quantity' => 0,
                        'after_quantity' => $quantity,
                        'unit_cost' => $unitCost,
                        'total_cost' => $quantity * $unitCost,
                    ]
                );
            }

            // A received purchase order and GRN for the main raw materials.
            $receivedPurchase = PurchaseOrder::firstOrCreate(
                [
                    'supplier_id' => $suppliers['supplier@demo.test']->id,
                    'status' => 'received',
                ]
            );

            foreach ([
                'Flour' => [100, 18.50],
                'Sugar' => [60, 32.00],
                'Packaging Box' => [250, 4.25],
            ] as $name => [$quantity, $price]) {
                $purchaseItem = PurchaseOrderItem::firstOrNew([
                    'purchase_order_id' => $receivedPurchase->id,
                    'item_id' => $items[$name]->id,
                ]);
                $purchaseItem->forceFill([
                    'quantity' => $quantity,
                    'price' => $price,
                    'total' => $quantity * $price,
                ])->save();
            }

            $grn = Grn::firstOrCreate([
                'purchase_order_id' => $receivedPurchase->id,
            ]);

            foreach ([
                'Flour' => 100,
                'Sugar' => 60,
                'Packaging Box' => 250,
            ] as $name => $quantity) {
                GrnItem::updateOrCreate(
                    [
                        'grn_id' => $grn->id,
                        'item_id' => $items[$name]->id,
                    ],
                    ['received_quantity' => $quantity]
                );
            }

            // A pending purchase order visitors can inspect or receive.
            $pendingPurchase = PurchaseOrder::firstOrCreate(
                [
                    'supplier_id' => $suppliers['fresh-foods@demo.test']->id,
                    'status' => 'pending',
                ]
            );

            foreach ([
                'Cocoa Powder' => [10, 120.00],
                'Butter' => [15, 180.00],
                'Milk' => [20, 28.00],
            ] as $name => [$quantity, $price]) {
                $purchaseItem = PurchaseOrderItem::firstOrNew([
                    'purchase_order_id' => $pendingPurchase->id,
                    'item_id' => $items[$name]->id,
                ]);
                $purchaseItem->forceFill([
                    'quantity' => $quantity,
                    'price' => $price,
                    'total' => $quantity * $price,
                ])->save();
            }

            // Recipe: one Demo Cake uses flour, sugar, and one box.
            $recipe = Recipe::updateOrCreate(
                ['output_item_id' => $items['Demo Cake']->id],
                ['output_quantity' => 1]
            );

            foreach ([
                'Flour' => 0.5,
                'Sugar' => 0.2,
                'Packaging Box' => 1,
            ] as $name => $quantity) {
                RecipeItem::updateOrCreate(
                    [
                        'recipe_id' => $recipe->id,
                        'item_id' => $items[$name]->id,
                    ],
                    ['quantity' => $quantity]
                );
            }

            $completedProduction = ProductionOrder::firstOrCreate(
                [
                    'recipe_id' => $recipe->id,
                    'quantity' => 10,
                    'status' => 'completed',
                ]
            );

            ProductionOrder::firstOrCreate(
                [
                    'recipe_id' => $recipe->id,
                    'quantity' => 20,
                    'status' => 'pending',
                ]
            );

            $productionBatch = InventoryBatch::updateOrCreate(
                [
                    'item_id' => $items['Demo Cake']->id,
                    'received_at' => '2026-12-10 09:00:00',
                    'unit_cost' => 19.90,
                ],
                [
                    'quantity' => 10,
                    'remaining_quantity' => 10,
                ]
            );

            $movement = function (string $item, string $type, float $quantity, float $before, float $after, float $unitCost, string $referenceType, int $referenceId) use ($items): void {
                StockMovement::updateOrCreate(
                    [
                        'item_id' => $items[$item]->id,
                        'type' => $type,
                        'reference_type' => $referenceType,
                        'reference_id' => $referenceId,
                    ],
                    [
                        'quantity' => $quantity,
                        'before_quantity' => $before,
                        'after_quantity' => $after,
                        'unit_cost' => $unitCost,
                        'total_cost' => $quantity * $unitCost,
                    ]
                );
            };

            $movement('Flour', 'production_out', 5, 100, 95, 18.50, ProductionOrder::class, $completedProduction->id);
            $movement('Sugar', 'production_out', 2, 60, 58, 32.00, ProductionOrder::class, $completedProduction->id);
            $movement('Packaging Box', 'production_out', 10, 250, 240, 4.25, ProductionOrder::class, $completedProduction->id);
            $movement('Demo Cake', 'production_in', 10, 40, 50, 19.90, ProductionOrder::class, $completedProduction->id);

            // Completed sales orders with FIFO cost and profit.
            $cakeOrder = Order::firstOrCreate(
                [
                    'status' => 'completed',
                    'total' => 450,
                    'total_cost' => 275,
                    'profit' => 175,
                ]
            );

            OrderItem::updateOrCreate(
                [
                    'order_id' => $cakeOrder->id,
                    'item_id' => $items['Demo Cake']->id,
                ],
                [
                    'quantity' => 5,
                    'selling_price' => 90,
                    'total' => 450,
                    'unit_cost' => 55,
                    'total_cost' => 275,
                    'profit' => 175,
                ]
            );

            $movement('Demo Cake', 'sale', 5, 50, 45, 55.00, Order::class, $cakeOrder->id);

            $bakeryOrder = Order::firstOrCreate(
                [
                    'status' => 'completed',
                    'total' => 1010,
                    'total_cost' => 500,
                    'profit' => 510,
                ]
            );

            foreach ([
                'Chocolate Cake' => [4, 140, 70],
                'Croissant' => [10, 45, 22],
            ] as $name => [$quantity, $sellingPrice, $unitCost]) {
                OrderItem::updateOrCreate(
                    [
                        'order_id' => $bakeryOrder->id,
                        'item_id' => $items[$name]->id,
                    ],
                    [
                        'quantity' => $quantity,
                        'selling_price' => $sellingPrice,
                        'total' => $quantity * $sellingPrice,
                        'unit_cost' => $unitCost,
                        'total_cost' => $quantity * $unitCost,
                        'profit' => $quantity * ($sellingPrice - $unitCost),
                    ]
                );
            }

            $movement('Chocolate Cake', 'sale', 4, 30, 26, 70.00, Order::class, $bakeryOrder->id);
            $movement('Croissant', 'sale', 10, 80, 70, 22.00, Order::class, $bakeryOrder->id);

            // Waste record for damaged packaging.
            $waste = Waste::firstOrCreate([
                'reason' => 'Demo damaged packaging boxes',
            ]);

            WasteItem::updateOrCreate(
                [
                    'waste_id' => $waste->id,
                    'item_id' => $items['Packaging Box']->id,
                ],
                [
                    'quantity' => 2,
                    'unit_cost' => 4.25,
                    'total_cost' => 8.50,
                ]
            );

            $movement('Packaging Box', 'waste', 2, 240, 238, 4.25, Waste::class, $waste->id);

            // Completed stock count with one small flour variance.
            $stockCount = StockCount::firstOrCreate([
                'status' => 'completed',
            ]);

            foreach ([
                'Flour' => [95, 94, 18.50],
                'Sugar' => [58, 58, 32.00],
                'Packaging Box' => [238, 238, 4.25],
                'Demo Cake' => [45, 45, 55.00],
            ] as $name => [$systemQuantity, $actualQuantity, $unitCost]) {
                $difference = $actualQuantity - $systemQuantity;

                StockCountItem::updateOrCreate(
                    [
                        'stock_count_id' => $stockCount->id,
                        'item_id' => $items[$name]->id,
                    ],
                    [
                        'system_quantity' => $systemQuantity,
                        'actual_quantity' => $actualQuantity,
                        'difference' => $difference,
                        'unit_cost' => $unitCost,
                        'total_cost' => abs($difference) * $unitCost,
                    ]
                );
            }

            $movement('Flour', 'adjustment', 1, 95, 94, 18.50, StockCount::class, $stockCount->id);

            // Database notifications so the notifications endpoint is not empty.
            $notifications = [
                ['App\\Notifications\\PurchaseCreatedNotification', 'Demo purchase order created', $receivedPurchase->id],
                ['App\\Notifications\\ProductionExecutedNotification', 'Demo production order completed', $completedProduction->id],
                ['App\\Notifications\\OrderCreatedNotification', 'Demo sales order created', $cakeOrder->id],
                ['App\\Notifications\\WasteCreatedNotification', 'Demo waste record created', $waste->id],
                ['App\\Notifications\\StockAdjustedNotification', 'Demo stock count completed', $stockCount->id],
            ];

            foreach ($notifications as $index => [$type, $message, $referenceId]) {
                $uuid = sprintf(
                    '%08x-%04x-%04x-%04x-%012x',
                    20261219,
                    $index + 1,
                    4000 + $index,
                    8000 + $index,
                    $referenceId
                );

                DB::table('notifications')->updateOrInsert(
                    ['id' => $uuid],
                    [
                        'type' => $type,
                        'notifiable_type' => User::class,
                        'notifiable_id' => $demoUser->id,
                        'data' => json_encode([
                            'message' => $message,
                            'reference_id' => $referenceId,
                        ]),
                        'read_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }
}

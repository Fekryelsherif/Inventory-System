<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * Seed a public demo account and a small, coherent inventory dataset.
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
            User::updateOrCreate(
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

            $kilogram = Unit::updateOrCreate(
                ['name' => 'Kilogram'],
                ['description' => 'Weight measured in kilograms']
            );

            $piece = Unit::updateOrCreate(
                ['name' => 'Piece'],
                ['description' => 'Individual countable unit']
            );

            $rawMaterials = Category::updateOrCreate(
                ['name' => 'Raw Materials'],
                ['description' => 'Ingredients and packaging used in production']
            );

            $finishedProducts = Category::updateOrCreate(
                ['name' => 'Finished Products'],
                ['description' => 'Products ready for sale']
            );

            Supplier::updateOrCreate(
                ['email' => 'supplier@demo.test'],
                [
                    'fname' => 'Demo',
                    'lname' => 'Supplier',
                    'phone' => '01000000002',
                    'address' => 'Demo supplier address',
                ]
            );

            $items = [
                [
                    'name' => 'Flour',
                    'description' => 'Demo raw material for production recipes',
                    'category_id' => $rawMaterials->id,
                    'unit_id' => $kilogram->id,
                    'type' => 'raw',
                    'quantity' => 100,
                    'unit_cost' => 18.50,
                    'received_at' => '2026-12-01 09:00:00',
                ],
                [
                    'name' => 'Sugar',
                    'description' => 'Demo raw material for production recipes',
                    'category_id' => $rawMaterials->id,
                    'unit_id' => $kilogram->id,
                    'type' => 'raw',
                    'quantity' => 60,
                    'unit_cost' => 32.00,
                    'received_at' => '2026-12-02 09:00:00',
                ],
                [
                    'name' => 'Packaging Box',
                    'description' => 'Demo packaging material',
                    'category_id' => $rawMaterials->id,
                    'unit_id' => $piece->id,
                    'type' => 'raw',
                    'quantity' => 250,
                    'unit_cost' => 4.25,
                    'received_at' => '2026-12-03 09:00:00',
                ],
                [
                    'name' => 'Demo Cake',
                    'description' => 'Demo finished product ready for sale',
                    'category_id' => $finishedProducts->id,
                    'unit_id' => $piece->id,
                    'type' => 'finished',
                    'quantity' => 40,
                    'unit_cost' => 55.00,
                    'received_at' => '2026-12-04 09:00:00',
                ],
            ];

            foreach ($items as $data) {
                $item = Item::updateOrCreate(
                    ['name' => $data['name']],
                    [
                        'description' => $data['description'],
                        'category_id' => $data['category_id'],
                        'unit_id' => $data['unit_id'],
                        'type' => $data['type'],
                    ]
                );

                Inventory::updateOrCreate(
                    ['item_id' => $item->id],
                    ['quantity' => $data['quantity']]
                );

                $batch = InventoryBatch::firstOrCreate(
                    [
                        'item_id' => $item->id,
                        'received_at' => $data['received_at'],
                        'unit_cost' => $data['unit_cost'],
                    ],
                    [
                        'quantity' => $data['quantity'],
                        'remaining_quantity' => $data['quantity'],
                    ]
                );

                StockMovement::firstOrCreate(
                    [
                        'item_id' => $item->id,
                        'type' => 'purchase',
                        'reference_type' => InventoryBatch::class,
                        'reference_id' => $batch->id,
                    ],
                    [
                        'quantity' => $data['quantity'],
                        'before_quantity' => 0,
                        'after_quantity' => $data['quantity'],
                        'unit_cost' => $data['unit_cost'],
                        'total_cost' => $data['quantity'] * $data['unit_cost'],
                    ]
                );
            }
        });
    }
}

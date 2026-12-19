<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\Item;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FifoOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Item $item;
    private InventoryBatch $oldestBatch;
    private InventoryBatch $newestBatch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'fname' => 'Demo',
            'lname' => 'Reviewer',
            'email' => 'reviewer@example.test',
            'password' => 'password',
            'phone' => '01000000000',
            'role' => 'admin',
        ]);

        $category = Category::create(['name' => 'Finished Products']);
        $unit = Unit::create(['name' => 'Piece']);

        $this->item = Item::create([
            'name' => 'FIFO Test Cake',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'type' => 'finished',
        ]);

        Inventory::create([
            'item_id' => $this->item->id,
            'quantity' => 20,
        ]);

        // Insert the newer batch first to prove consumption follows
        // received_at (FIFO), not the batches' insertion order or IDs.
        $this->newestBatch = InventoryBatch::create([
            'item_id' => $this->item->id,
            'quantity' => 10,
            'remaining_quantity' => 10,
            'unit_cost' => 8,
            'received_at' => now()->subDay(),
        ]);

        $this->oldestBatch = InventoryBatch::create([
            'item_id' => $this->item->id,
            'quantity' => 10,
            'remaining_quantity' => 10,
            'unit_cost' => 5,
            'received_at' => now()->subDays(2),
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_order_consumes_oldest_batches_first_and_calculates_fifo_cost(): void
    {
        $response = $this->postJson('/api/orders', [
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'quantity' => 12,
                    'selling_price' => 10,
                ],
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.total', '120.00')
            ->assertJsonPath('data.total_cost', '66.00')
            ->assertJsonPath('data.profit', '54.00');

        // FIFO cost: (10 x 5) from the oldest batch + (2 x 8) from the next.
        $this->assertEqualsWithDelta(0, (float) $this->oldestBatch->fresh()->remaining_quantity, 0.001);
        $this->assertEqualsWithDelta(8, (float) $this->newestBatch->fresh()->remaining_quantity, 0.001);
        $this->assertEqualsWithDelta(
            8,
            (float) Inventory::where('item_id', $this->item->id)->value('quantity'),
            0.001
        );

        $this->assertDatabaseHas('order_items', [
            'item_id' => $this->item->id,
            'quantity' => '12.000',
            'selling_price' => '10.00',
            'unit_cost' => '5.50',
            'total_cost' => '66.00',
            'profit' => '54.00',
            'total' => '120.00',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $this->item->id,
            'type' => 'sale',
            'quantity' => '12.000',
            'before_quantity' => '20.000',
            'after_quantity' => '8.000',
            'unit_cost' => '5.5000',
            'total_cost' => '66.0000',
            'reference_type' => Order::class,
        ]);
    }

    public function test_order_with_insufficient_stock_is_rolled_back(): void
    {
        $this->withoutExceptionHandling();

        try {
            $this->postJson('/api/orders', [
                'items' => [
                    [
                        'item_id' => $this->item->id,
                        'quantity' => 21,
                        'selling_price' => 10,
                    ],
                ],
            ]);

            $this->fail('Expected the order to fail because stock is insufficient.');
        } catch (Exception $exception) {
            $this->assertStringContainsString('المخزون غير كافي', $exception->getMessage());
        }

        $this->assertEqualsWithDelta(10, (float) $this->oldestBatch->fresh()->remaining_quantity, 0.001);
        $this->assertEqualsWithDelta(10, (float) $this->newestBatch->fresh()->remaining_quantity, 0.001);
        $this->assertEqualsWithDelta(
            20,
            (float) Inventory::where('item_id', $this->item->id)->value('quantity'),
            0.001
        );
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(0, StockMovement::count());
    }
}

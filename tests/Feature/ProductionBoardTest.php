<?php

namespace Tests\Feature;

use App\Livewire\Production\ProductionBoard;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionBoardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Customer $customer;

    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Produksi Staff',
            'username' => 'staff_prod',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'no_customer' => 'CUST-0001',
            'nama' => 'Ahmad Dahlan',
            'no_hp' => '081234567890',
        ]);

        $category = Category::create([
            'kode_kategori' => 'KAT-001',
            'nama_kategori' => 'Kaos Polo',
            'tipe' => 'produk',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'kode_produk' => 'PRD-001',
            'nama_produk' => 'Kaos Polo Lacoste',
            'satuan' => 'pcs',
            'harga_default' => 75000,
            'is_active' => true,
        ]);

        $txService = app(TransactionService::class);
        $this->transaction = $txService->createTransaction([
            'customer_id' => $this->customer->id,
            'tanggal_transaksi' => now()->toDateString(),
            'deadline' => now()->addDays(3)->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'nama_produk' => $product->nama_produk,
                    'jumlah' => 12,
                    'harga' => 75000,
                ],
            ],
            'initial_payment' => 900000,
        ], $this->user);
    }

    public function test_production_board_screen_can_be_rendered(): void
    {
        $this->actingAs($this->user)
            ->get(route('production.board'))
            ->assertStatus(200)
            ->assertSee('Papan Monitoring Produksi');
    }

    public function test_can_switch_view_mode_between_kanban_and_vertical(): void
    {
        Livewire::actingAs($this->user)
            ->test(ProductionBoard::class)
            ->assertSet('viewMode', 'kanban')
            ->call('setViewMode', 'vertical')
            ->assertSet('viewMode', 'vertical')
            ->assertSee('Pesanan')
            ->call('setViewMode', 'kanban')
            ->assertSet('viewMode', 'kanban');
    }

    public function test_order_card_contains_link_to_transaction_detail(): void
    {
        $detailUrl = route('transactions.detail', $this->transaction);

        Livewire::actingAs($this->user)
            ->test(ProductionBoard::class)
            ->assertSee($this->transaction->invoice_no)
            ->assertSee($detailUrl);
    }

    public function test_can_advance_production_stage(): void
    {
        Livewire::actingAs($this->user)
            ->test(ProductionBoard::class)
            ->call('advanceStage', $this->transaction->id)
            ->assertDispatched('toast');

        $this->assertEquals('jahit', $this->transaction->fresh()->status_produksi);
    }

    public function test_can_filter_overdue_orders(): void
    {
        $txService = app(TransactionService::class);
        $overdueTx = $txService->createTransaction([
            'customer_id' => $this->customer->id,
            'tanggal_transaksi' => now()->subDays(5)->toDateString(),
            'deadline' => now()->subDays(2)->toDateString(),
            'items' => [
                [
                    'product_id' => Product::first()->id,
                    'nama_produk' => 'Kaos Overdue',
                    'jumlah' => 5,
                    'harga' => 50000,
                ],
            ],
            'initial_payment' => 250000,
        ], $this->user);

        Livewire::actingAs($this->user)
            ->test(ProductionBoard::class)
            ->assertSee($this->transaction->invoice_no)
            ->assertSee($overdueTx->invoice_no)
            ->set('onlyOverdue', true)
            ->assertSee($overdueTx->invoice_no)
            ->assertDontSee($this->transaction->invoice_no);
    }
}

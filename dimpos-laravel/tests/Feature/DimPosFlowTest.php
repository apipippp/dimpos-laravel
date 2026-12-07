<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Services\SettingService;
use App\Services\ThermalPrinterService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DimPosFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(SettingService::class)->flushCache();
        $this->seed(DatabaseSeeder::class);
        app(SettingService::class)->flushCache();
    }

    public function test_guest_is_redirected_to_login_and_rbac_protects_admin_routes(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/pos')->assertRedirect(route('login'));

        $kasir = User::where('username', 'kasir')->firstOrFail();
        $this->actingAs($kasir)->get('/pos')->assertOk();
        $this->actingAs($kasir)->get('/transaksi')->assertOk();
        $this->actingAs($kasir)->get('/laporan')->assertOk();

        // Kasir cannot access admin-only pages
        $this->actingAs($kasir)->get('/menu')->assertRedirect(route('pos.index'));
        $this->actingAs($kasir)->get('/pengaturan')->assertRedirect(route('pos.index'));
        $this->actingAs($kasir)->get('/backup')->assertRedirect(route('pos.index'));

        // Admin can access all pages
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/menu')->assertOk();
        $this->actingAs($admin)->get('/pengaturan')->assertOk();
        $this->actingAs($admin)->get('/backup')->assertOk();
    }

    public function test_increment_1_crud_menu_takeaway_order_escpos_and_receipt_pdf(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $kasir = User::where('username', 'kasir')->firstOrFail();

        // Admin creates a new category and menu
        $this->actingAs($admin)
            ->post(route('categories.store'), ['name' => 'Paket Hemat'])
            ->assertRedirect(route('menus.index'));

        $cat = Category::where('name', 'Paket Hemat')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('menus.store'), [
                'name' => 'Paket Dimsum Party',
                'category_id' => $cat->id,
                'price' => 35000,
                'description' => 'Isi 10 pcs',
                'is_available' => 1,
            ])
            ->assertRedirect(route('menus.index'));

        $menu = Menu::where('name', 'Paket Dimsum Party')->firstOrFail();

        // Dine-in must be rejected per updated SDLC Incremental PDF
        $this->actingAs($kasir)
            ->postJson(route('pos.orders.store'), [
                'order_type' => 'dinein',
                'payment_method' => 'cash',
                'paid_amount' => 50000,
                'items' => [['id' => $menu->id, 'qty' => 1]],
            ])
            ->assertStatus(422);

        // Takeaway order succeeds, merges duplicate IDs, computes queue & change
        $res = $this->actingAs($kasir)
            ->postJson(route('pos.orders.store'), [
                'order_type' => 'takeaway',
                'payment_method' => 'cash',
                'customer_name' => 'Budi',
                'paid_amount' => 100000,
                'items' => [
                    ['id' => $menu->id, 'qty' => 1],
                    ['id' => $menu->id, 'qty' => 1],
                ],
            ])
            ->assertStatus(201)
            ->assertJson(['ok' => true, 'queue_number' => '#001']);

        $order = Order::with(['items', 'cashier'])->findOrFail($res->json('id'));
        $this->assertSame(70000, $order->subtotal);
        $this->assertSame(70000, $order->total);
        $this->assertSame(30000, $order->change_amount);
        $this->assertCount(1, $order->items);
        $this->assertSame(2, $order->items->first()->qty);

        // Receipt HTML & PDF & raw ESC/POS bytes
        $this->actingAs($kasir)->get(route('receipt.show', $order))
            ->assertOk()
            ->assertSee('ANTREAN #001')
            ->assertSee('Paket Dimsum Party');

        $pdfResponse = $this->actingAs($kasir)->get(route('receipt.pdf', $order));
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $escposBytes = app(ThermalPrinterService::class)->buildEscPosBytes($order, '58');
        $this->assertStringContainsString('Cemil.Land', $escposBytes);
        $this->assertStringContainsString('ANTREAN #001', $escposBytes);
        $this->assertStringContainsString($order->code, $escposBytes);
    }

    public function test_increment_2_delivery_shipping_and_multi_order_parallel_drafts(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $menu = Menu::firstOrFail();

        // Save 2 parallel drafts (Customer A Takeaway + Customer B Delivery)
        $draftA = $this->actingAs($kasir)
            ->postJson(route('pos.drafts.save'), [
                'order_type' => 'takeaway',
                'customer_name' => 'Pelanggan A',
                'items' => [['id' => $menu->id, 'qty' => 1]],
            ])
            ->assertStatus(201)
            ->json('draft');

        $draftB = $this->actingAs($kasir)
            ->postJson(route('pos.drafts.save'), [
                'order_type' => 'delivery',
                'customer_name' => 'Pelanggan B (WA)',
                'address' => 'Jl. Jenderal Soedirman No. 12',
                'distance_km' => 4.3,
                'payment_method' => 'qris',
                'items' => [['id' => $menu->id, 'qty' => 2]],
            ])
            ->assertStatus(201)
            ->json('draft');

        $this->assertSame(2, Order::drafts()->count());
        $this->assertSame(0, Order::finalized()->count());

        // Finalize Draft B as Delivery + QRIS (4.3 km => ceil(2.3)*2000 = 6000)
        $orderRes = $this->actingAs($kasir)
            ->postJson(route('pos.orders.store'), [
                'draft_id' => $draftB['id'],
                'order_type' => 'delivery',
                'payment_method' => 'qris',
                'customer_name' => 'Pelanggan B (WA)',
                'address' => 'Jl. Jenderal Soedirman No. 12',
                'distance_km' => 4.3,
                'items' => [['id' => $menu->id, 'qty' => 2]],
            ])
            ->assertStatus(201);

        $order = Order::findOrFail($orderRes->json('id'));
        $this->assertFalse($order->is_draft);
        $this->assertSame('delivery', $order->order_type);
        $this->assertSame(6000, $order->shipping_fee);
        $this->assertSame(($menu->price * 2) + 6000, $order->total);
        $this->assertSame($order->total, $order->paid_amount);
        $this->assertSame(1, Order::drafts()->count());

        // Update order status flow
        $this->actingAs($kasir)
            ->patch(route('orders.status', $order), ['status' => 'siap'])
            ->assertRedirect();
        $this->assertSame('siap', $order->fresh()->status);

        // Delete remaining Draft A
        $this->actingAs($kasir)
            ->deleteJson(route('pos.drafts.destroy', $draftA['id']))
            ->assertOk();
        $this->assertSame(0, Order::drafts()->count());
    }

    public function test_increment_3_daily_report_pdf_export_and_sql_backup(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $menu = Menu::where('name', 'Dimsum Mentai Original')->firstOrFail();

        // Create 1 Takeaway Cash + 1 Delivery Transfer + 1 Voided order
        $this->actingAs($admin)->postJson(route('pos.orders.store'), [
            'order_type' => 'takeaway',
            'payment_method' => 'cash',
            'paid_amount' => 30000,
            'items' => [['id' => $menu->id, 'qty' => 2]], // 30.000
        ])->assertStatus(201);

        $dlvId = $this->actingAs($admin)->postJson(route('pos.orders.store'), [
            'order_type' => 'delivery',
            'payment_method' => 'transfer',
            'address' => 'Blater, Kalimanah',
            'distance_km' => 3.5, // excess 1.5 -> 2 km -> 4.000
            'items' => [['id' => $menu->id, 'qty' => 1]], // 15.000 + 4.000 = 19.000
        ])->assertStatus(201)->json('id');

        $voidId = $this->actingAs($admin)->postJson(route('pos.orders.store'), [
            'order_type' => 'takeaway',
            'payment_method' => 'cash',
            'paid_amount' => 15000,
            'items' => [['id' => $menu->id, 'qty' => 1]],
        ])->assertStatus(201)->json('id');

        $this->actingAs($admin)
            ->patch(route('orders.status', $voidId), ['status' => 'batal'])
            ->assertRedirect();

        // Report page shows exact omset (30.000 + 19.000 = Rp 49.000) & ongkir (Rp 4.000)
        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Rp 49.000')
            ->assertSee('Rp 4.000');

        // Official PDF export returns valid PDF binary
        $pdf = $this->actingAs($admin)->get(route('reports.pdf'));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        // SQL Backup returns valid SQL dump with tables & inserts
        $sqlRes = $this->actingAs($admin)->post(route('backup.download'));
        $sqlRes->assertOk();
        $sql = $sqlRes->getContent();
        $this->assertStringContainsString('-- DimPOS Laravel SQL Backup', $sql);
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('INSERT INTO `orders`', $sql);
        $this->assertNotEmpty(app(SettingService::class)->get('last_backup'));

        $this->assertNotNull(Order::find($dlvId));
    }

    public function test_public_storage_fallback_serves_menu_images_and_blocks_traversal(): void
    {
        $res = $this->get('/storage/menus/dimsum-mentai-original.png');
        $res->assertOk();
        $res->assertHeader('Content-Type', 'image/png');

        $this->get('/storage/menus/tidak-ada.png')->assertNotFound();
        $this->get('/storage/.gitignore')->assertNotFound();
        $this->get('/storage/../../.env')->assertNotFound();
        $this->get('/storage/..%2F..%2F.env')->assertNotFound();
    }
}

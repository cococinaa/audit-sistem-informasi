<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class ErpWebViewsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Welcome to Rona Studio');
    }

    public function test_register_page_and_registration_flow(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Daftar Akun Baru');

        $registerResponse = $this->post('/register', [
            'name' => 'Test User Kasir',
            'email' => 'testkasir@ronastudio.id',
            'role' => 'cashier',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $registerResponse->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', ['email' => 'testkasir@ronastudio.id', 'role' => 'cashier']);
    }

    public function test_dashboard_renders_successfully_for_owner(): void
    {
        $owner = User::where('role', 'owner')->first();
        $response = $this->actingAs($owner)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Halo,');
        $response->assertSee('Penjualan Hari Ini');
    }

    public function test_sales_pages_render_successfully(): void
    {
        $owner = User::where('role', 'owner')->first();
        $response = $this->actingAs($owner)->get('/sales');
        $response->assertStatus(200);
        $response->assertSee('Penjualan');

        $detailResponse = $this->actingAs($owner)->get('/sales/1');
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('S00007');
    }

    public function test_inventory_page_renders_successfully(): void
    {
        $owner = User::where('role', 'owner')->first();
        $response = $this->actingAs($owner)->get('/inventory');
        $response->assertStatus(200);
        $response->assertSee('Persediaan');
        $response->assertSee('KTS-BLK-S');
    }

    public function test_purchase_pages_render_successfully(): void
    {
        $owner = User::where('role', 'owner')->first();
        $response = $this->actingAs($owner)->get('/purchase');
        $response->assertStatus(200);
        $response->assertSee('Pembelian');

        $detailResponse = $this->actingAs($owner)->get('/purchase/1');
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('PO0009');
    }

    public function test_pos_page_renders_successfully(): void
    {
        $cashier = User::where('role', 'cashier')->first();
        $response = $this->actingAs($cashier)->get('/pos');
        $response->assertStatus(200);
        $response->assertSee('Point of Sale');
        $response->assertSee('POS/2026/001');
    }

    public function test_accounting_page_renders_successfully(): void
    {
        $finance = User::where('role', 'finance')->first();
        $response = $this->actingAs($finance)->get('/accounting');
        $response->assertStatus(200);
        $response->assertSee('Akuntansi');
        $response->assertSee('OPEN/2026/001');
    }

    public function test_scenarios_suite_renders_successfully(): void
    {
        $owner = User::where('role', 'owner')->first();
        $response = $this->actingAs($owner)->get('/scenarios');
        $response->assertStatus(200);
        $response->assertSee('Suite Pengujian T-01 s/d T-36');
        $response->assertSee('Decision Defense');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_request_and_admin_flow_without_medicine_list_or_price(): void
    {
        // 1. Setup Patient and Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@sifantar.com'],
            ['name' => 'Admin Apotek', 'password' => bcrypt('password'), 'role' => 'admin']
        );

        $patient = User::firstOrCreate(
            ['email' => 'pasien_test@sifantar.com'],
            ['name' => 'Pasien Budi', 'password' => bcrypt('password'), 'role' => 'patient', 'address' => 'Jl. Tebet Raya No. 12']
        );

        // 2. Patient accesses delivery-request page
        $response = $this->actingAs($patient)->get(route('delivery-request.create'));
        $response->assertStatus(200);
        $response->assertDontSee('name="medicine_list"', false);
        $response->assertSee('Verifikasi Obat oleh Apoteker');
        $response->assertSee('Alamat Pengantaran');

        // 3. Patient submits delivery request
        $postData = [
            'address' => 'Jl. Rasuna Said No. 45, Jakarta Selatan',
            'latitude' => -6.225,
            'longitude' => 106.831,
        ];

        $postResponse = $this->actingAs($patient)->post(route('delivery-request.store'), $postData);
        $postResponse->assertRedirect(route('page', 'home'));
        $postResponse->assertSessionHas('success');

        // Assert delivery created
        $delivery = Delivery::where('patient_id', $patient->id)->latest()->first();
        $this->assertNotNull($delivery);
        $this->assertEquals('pending', $delivery->status);
        $this->assertEquals('Jl. Rasuna Said No. 45, Jakarta Selatan', $delivery->delivery_address);
        $this->assertEquals(0, $delivery->total_price);
        $this->assertCount(0, $delivery->items);

        // 4. Admin Dashboard shows delivery address (no medicine-input warning)
        $adminDashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $adminDashboard->assertStatus(200);
        $adminDashboard->assertSee('Jl. Rasuna Said No. 45, Jakarta Selatan');
        $adminDashboard->assertDontSee('Menunggu input resep/obat apoteker');

        // 5. Admin opens delivery detail page -> NO Daftar Obat, NO Total Harga, NO Input Obat
        $adminView = $this->actingAs($admin)->get(route('admin.delivery.show', $delivery->id));
        $adminView->assertStatus(200);
        $adminView->assertSee('Detail Pesanan');
        $adminView->assertSee('Alamat Pengiriman');
        $adminView->assertDontSee('Daftar Obat (Resep)');
        $adminView->assertDontSee('Total Harga Obat');
        $adminView->assertDontSee('Input Obat / Resep');
        $adminView->assertDontSee('Harga Satuan');

        // 6. Admin updates status: pending -> preparing -> ready -> awaiting_courier
        $this->actingAs($admin)->post(route('admin.delivery.status', $delivery->id), ['status' => 'preparing']);
        $delivery->refresh();
        $this->assertEquals('preparing', $delivery->status);

        $this->actingAs($admin)->post(route('admin.delivery.status', $delivery->id), ['status' => 'ready']);
        $delivery->refresh();
        $this->assertEquals('ready', $delivery->status);

        $this->actingAs($admin)->post(route('admin.delivery.status', $delivery->id), ['status' => 'awaiting_courier']);
        $delivery->refresh();
        $this->assertEquals('awaiting_courier', $delivery->status);
    }

    public function test_admin_can_create_order_from_chat_without_medicine_list_or_price(): void
    {
        $admin = User::create([
            'name' => 'Admin Chat Order',
            'email' => 'admin_chat_order@sifantar.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $patient = User::create([
            'name' => 'Pasien Chat Order',
            'email' => 'pasien_chat_order@sifantar.com',
            'password' => bcrypt('password'),
            'role' => 'patient',
            'address' => 'Kajen Pekalongan No. 10',
        ]);

        // Admin opens chat room -> order modal must not have medicine_list or total_price fields
        $chatView = $this->actingAs($admin)->get(route('chat', ['user_id' => $patient->id]));
        $chatView->assertStatus(200);
        $chatView->assertSee('Buat Pesanan Baru');
        $chatView->assertSee('Alamat Pengiriman');
        $chatView->assertDontSee('name="medicine_list"', false);
        $chatView->assertDontSee('name="total_price"', false);

        // Admin submits order directly from chat with address only
        $orderRes = $this->actingAs($admin)->post(route('admin.chat.order'), [
            'patient_id' => $patient->id,
            'delivery_address' => 'Kajen Pekalongan No. 10',
        ]);
        $orderRes->assertRedirect();
        $orderRes->assertSessionHas('success');

        $delivery = Delivery::where('patient_id', $patient->id)->latest()->first();
        $this->assertNotNull($delivery);
        $this->assertEquals('preparing', $delivery->status);
        $this->assertEquals('Kajen Pekalongan No. 10', $delivery->delivery_address);
        $this->assertEquals(0, $delivery->total_price);
        $this->assertCount(0, $delivery->items);
    }
}

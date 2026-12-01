<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TimezoneWibDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_page_and_home_display_wib_asia_jakarta_time(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 9, 0, 0, 'UTC')); // 16:00 WIB

        $patient = User::create([
            'name' => 'Pasien WIB',
            'email' => 'pasien_wib@sifantar.com',
            'password' => bcrypt('password'),
            'role' => 'patient',
        ]);

        // Stored in UTC as 08:07:00 -> must render as 15:07 WIB (not 08:07 WIB!)
        $notifToday = Notification::create([
            'user_id' => $patient->id,
            'title' => 'Obat Telah Sampai',
            'message' => 'Pesanan #ORD-20261130-798F telah sampai di tujuan.',
            'type' => 'success',
            'is_read' => false,
        ]);
        $notifToday->forceFill(['created_at' => Carbon::create(2026, 11, 30, 8, 7, 0, 'UTC')])->save();

        // Older notification (previous day UTC 08:03 -> 29 Nov 2026, 15:03 WIB)
        $notifYesterday = Notification::create([
            'user_id' => $patient->id,
            'title' => 'Menunggu Kurir',
            'message' => 'Pesanan #ORD-20261129-111A menunggu kurir.',
            'type' => 'delivery',
            'is_read' => false,
        ]);
        $notifYesterday->forceFill(['created_at' => Carbon::create(2026, 11, 29, 8, 3, 0, 'UTC')])->save();

        // Home page displays real latest notification in WIB, not hardcoded dummy 10:15 WIB
        $home = $this->actingAs($patient)->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('Obat Telah Sampai');
        $home->assertSee('15:07 WIB');
        $home->assertDontSee('08:07 WIB');
        $home->assertDontSee('#SFT-2026-0215');

        // Notifications page displays accurate WIB times and marks notifications as read
        $notifPage = $this->actingAs($patient)->get(route('notifications'));
        $notifPage->assertStatus(200);
        $notifPage->assertSee('15:07 WIB');
        $notifPage->assertSee('29 Nov 2026, 15:03 WIB');
        $notifPage->assertDontSee('08:07 WIB');
        $notifPage->assertDontSee('08:03 WIB');

        $this->assertTrue((bool) $notifToday->fresh()->is_read);
        $this->assertTrue((bool) $notifYesterday->fresh()->is_read);

        Carbon::setTestNow();
    }

    public function test_delivery_detail_history_and_tracking_display_wib_time(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 8, 10, 0, 'UTC')); // 15:10 WIB

        $admin = User::create([
            'name' => 'Admin WIB',
            'email' => 'admin_wib@sifantar.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $patient = User::create([
            'name' => 'Pasien WIB 2',
            'email' => 'pasien_wib2@sifantar.com',
            'password' => bcrypt('password'),
            'role' => 'patient',
        ]);

        $delivery = Delivery::create([
            'patient_id' => $patient->id,
            'status' => 'pending',
            'tracking_number' => 'ORD-20261130-WIB1',
            'delivery_address' => 'Kajen Pekalongan',
            'estimation_arrival' => Carbon::create(2026, 11, 30, 8, 30, 0, 'UTC'), // 15:30 WIB
            'total_price' => 0,
        ]);
        $delivery->forceFill(['created_at' => Carbon::create(2026, 11, 30, 8, 1, 0, 'UTC')])->save(); // 15:01 WIB

        // Admin delivery detail shows 30 Nov 2026, 15:01 WIB
        $adminDetail = $this->actingAs($admin)->get(route('admin.delivery.show', $delivery->id));
        $adminDetail->assertStatus(200);
        $adminDetail->assertSee('30 Nov 2026, 15:01 WIB');

        // History shows 30 Nov 2026, 15:01 WIB
        $history = $this->actingAs($patient)->get(route('history'));
        $history->assertStatus(200);
        $history->assertSee('30 Nov 2026, 15:01 WIB');

        // Tracking page & API show 15:30 WIB
        $tracking = $this->actingAs($patient)->get(route('tracking.show', $delivery->id));
        $tracking->assertStatus(200);
        $tracking->assertSee('15:30 WIB');

        $api = $this->actingAs($patient)->getJson(route('tracking.api', $delivery->id));
        $api->assertStatus(200)->assertJsonPath('eta', '15:30');

        Carbon::setTestNow();
    }
}

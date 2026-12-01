<?php

namespace Tests\Feature;

use App\Http\Controllers\ChatController;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminAndPatient(): array
    {
        $admin = User::create([
            'name' => 'Admin Farmasi',
            'email' => 'admin_chat_test@sifantar.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $patient = User::create([
            'name' => 'Pasien Sari',
            'email' => 'pasien_chat_test@sifantar.com',
            'password' => bcrypt('password'),
            'role' => 'patient',
            'address' => 'Sambiroto RT 7/ RW 4 Kecamatan Kajen',
        ]);

        return [$admin, $patient];
    }

    public function test_welcome_menu_appears_immediately_for_new_patient_without_creating_db_rows(): void
    {
        [$admin, $patient] = $this->createAdminAndPatient();

        $response = $this->actingAs($patient)->get(route('chat'));

        $response->assertStatus(200);
        $response->assertSee('Selamat datang di SIFANTAR, ada yang bisa kami bantu?');
        $response->assertSee('Delivery Obat');
        $response->assertSee('Lanjut Chat ke Admin Farmasi');
        $response->assertSee(route('delivery-request.create'));
        $response->assertDontSee('Belum ada percakapan');

        // Opening chat alone must NOT pollute the database or admin inbox
        $this->assertDatabaseCount('chats', 0);

        $adminInbox = $this->actingAs($admin)->get(route('admin.chat'));
        $adminInbox->assertStatus(200);
        $adminInbox->assertSee('Inbox kosong');
        $adminInbox->assertSee('0 Baru');
    }

    public function test_patient_can_submit_delivery_request_directly_resulting_in_single_clean_message(): void
    {
        [$admin, $patient] = $this->createAdminAndPatient();

        // Patient opens chat (sees menu immediately), clicks Delivery Obat, submits request
        $this->actingAs($patient)->get(route('chat'))->assertStatus(200);

        $this->actingAs($patient)->post(route('delivery-request.store'), [
            'address' => 'Sambiroto RT 7/ RW 4 Kecamatan Kajen Kabupaten Pekalongan',
            'latitude' => -7.02,
            'longitude' => 109.58,
        ])->assertRedirect(route('page', 'home'));

        // Exactly 1 chat message created (no dummy prompt, no delayed welcome row)
        $this->assertDatabaseCount('chats', 1);

        $patientChat = $this->actingAs($patient)->get(route('chat'));
        $patientChat->assertStatus(200);
        $patientChat->assertSee('Selamat datang di SIFANTAR, ada yang bisa kami bantu?');
        $patientChat->assertSee('Sambiroto RT 7/ RW 4 Kecamatan Kajen Kabupaten Pekalongan');

        // Admin inbox shows exactly 1 conversation card and 1 unread
        $adminInbox = $this->actingAs($admin)->get(route('admin.chat'));
        $adminInbox->assertStatus(200);
        $adminInbox->assertSee('1 Baru');
        $adminInbox->assertSee('Pasien Sari');
        $this->assertSame(1, substr_count($adminInbox->getContent(), 'data-patient-name="'));
    }

    public function test_sending_first_chat_does_not_create_duplicate_welcome_and_admin_inbox_groups_by_patient(): void
    {
        [$admin, $patient] = $this->createAdminAndPatient();

        // Patient sends 2 messages consecutively
        $this->actingAs($patient)->post(route('chat.store'), [
            'receiver_id' => $admin->id,
            'message' => 'Halo admin, saya mau konsultasi obat.',
        ])->assertRedirect();

        $this->actingAs($patient)->post(route('chat.store'), [
            'receiver_id' => $admin->id,
            'message' => 'Apakah paracetamol sirup tersedia?',
        ])->assertRedirect();

        // Only 2 real messages stored (no auto-welcome DB row)
        $this->assertDatabaseCount('chats', 2);

        // Admin inbox must show ONLY 1 card for Pasien Sari (grouped), with latest message & 2 unread
        $adminInbox = $this->actingAs($admin)->get(route('admin.chat'));
        $adminInbox->assertStatus(200);
        $adminInbox->assertSee('2 Baru');
        $adminInbox->assertSee('Apakah paracetamol sirup tersedia?');
        $this->assertSame(1, substr_count($adminInbox->getContent(), 'data-patient-name="'));

        // Admin opens chat room -> marks messages as read
        $adminRoom = $this->actingAs($admin)->get(route('chat', ['user_id' => $patient->id]));
        $adminRoom->assertStatus(200);
        $adminRoom->assertSee('Halo admin, saya mau konsultasi obat.');
        $adminRoom->assertSee('Apakah paracetamol sirup tersedia?');
        $adminRoom->assertDontSee('Selamat datang di SIFANTAR, ada yang bisa kami bantu?');

        // Admin replies
        $this->actingAs($admin)->post(route('chat.store'), [
            'receiver_id' => $patient->id,
            'message' => 'Tersedia bu, silakan kirim resepnya ya.',
        ])->assertRedirect();

        // Admin inbox still has 1 card, 0 unread, and shows "Anda:" preview
        $adminInboxAfter = $this->actingAs($admin)->get(route('admin.chat'));
        $adminInboxAfter->assertStatus(200);
        $adminInboxAfter->assertSee('0 Baru');
        $adminInboxAfter->assertSee('Anda:');
        $adminInboxAfter->assertSee('Tersedia bu, silakan kirim resepnya ya.');
        $this->assertSame(1, substr_count($adminInboxAfter->getContent(), 'data-patient-name="'));
    }

    public function test_legacy_welcome_rows_in_database_do_not_duplicate_or_pollute_admin_inbox(): void
    {
        [$admin, $patient] = $this->createAdminAndPatient();

        // Simulate legacy data before this fix
        Chat::create([
            'sender_id' => $patient->id,
            'receiver_id' => $admin->id,
            'message' => 'Pesan lama pasien',
            'is_read' => false,
        ]);
        Chat::create([
            'sender_id' => $admin->id,
            'receiver_id' => $patient->id,
            'message' => ChatController::WELCOME_MESSAGE,
            'is_read' => false,
        ]);

        // Patient sees welcome bubble ONLY ONCE (the static top greeting, not the legacy DB row)
        $patientView = $this->actingAs($patient)->get(route('chat'));
        $patientView->assertStatus(200);
        $this->assertSame(
            1,
            substr_count(strtolower($patientView->getContent()), ChatController::WELCOME_MESSAGE)
        );
        $patientView->assertSee('Pesan lama pasien');

        // Admin inbox shows the real patient message, NOT the legacy welcome text
        $adminInbox = $this->actingAs($admin)->get(route('admin.chat'));
        $adminInbox->assertStatus(200);
        $adminInbox->assertSee('Pesan lama pasien');
        $adminInbox->assertDontSee(ChatController::WELCOME_MESSAGE);
    }

    public function test_admin_chat_guards_missing_or_invalid_user_id(): void
    {
        [$admin] = $this->createAdminAndPatient();

        $this->actingAs($admin)->get(route('chat'))
            ->assertRedirect(route('admin.chat'));

        $this->actingAs($admin)->get(route('chat', ['user_id' => 999999]))
            ->assertStatus(404);
    }
}

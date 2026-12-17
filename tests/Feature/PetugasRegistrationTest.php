<?php

namespace Tests\Feature;

use App\Models\JadwalPakan;
use App\Models\PakanLog;
use App\Models\Satwa;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PetugasRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_pending_petugas_account_and_pending_accounts_cannot_sign_in(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Akun dapat digunakan setelah disetujui Admin.');

        $this->post(route('register.store'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas.baru@example.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user = User::where('email', 'petugas.baru@example.com')->firstOrFail();

        $this->assertSame('petugas', $user->role);
        $this->assertFalse($user->is_active);
        $this->assertNull($user->approved_at);
        $this->assertTrue(Hash::check('password-123', $user->password));
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password-123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Akun Anda belum aktif. Hubungi Admin untuk mendapatkan persetujuan.',
            ]);

        $this->assertGuest();
    }

    public function test_registration_validates_email_uniqueness_and_password_confirmation(): void
    {
        User::factory()->create(['email' => 'registered@example.com']);

        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Petugas Baru',
            'email' => 'registered@example.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-different',
        ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_can_approve_and_deactivate_petugas_but_petugas_cannot_manage_accounts(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $petugas->is_active = false;
        $petugas->approved_at = null;
        $petugas->save();

        $this->actingAs($admin)
            ->get(route('admin.petugas.index'))
            ->assertOk()
            ->assertSee($petugas->name)
            ->assertSee('Menunggu')
            ->assertSee('<article', false)
            ->assertSee('Tanggal daftar')
            ->assertSee('Verifikasi / Aktifkan');

        $this->patch(route('admin.petugas.status', $petugas), ['is_active' => 1])
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHas('success');
        $this->assertTrue($petugas->fresh()->is_active);
        $this->assertNotNull($petugas->fresh()->approved_at);

        $this->patch(route('admin.petugas.status', $petugas), ['is_active' => 0])
            ->assertRedirect(route('admin.petugas.index'));
        $this->assertFalse($petugas->fresh()->is_active);

        $this->actingAs($this->createUser('petugas'))
            ->get(route('admin.petugas.index'))
            ->assertForbidden();
    }

    public function test_admin_can_delete_inactive_petugas_without_removing_historical_schedule_or_stock_logs(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $petugas->forceFill([
            'is_active' => false,
            'approved_at' => now()->subDay(),
        ])->save();
        $satwa = Satwa::create([
            'nama_satwa' => 'Satwa Riwayat',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 1,
        ]);
        $jadwal = JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => now()->subDay()->toDateString(),
            'status' => 'Selesai',
            'catatan_petugas' => 'Laporan historis tetap dipertahankan.',
        ]);
        $log = PakanLog::create([
            'user_id' => $petugas->id,
            'jadwal_pakan_id' => $jadwal->id,
            'nama_pakan' => 'Pakan Historis',
            'satuan' => 'kg',
            'jumlah_berkurang' => 2,
            'sisa_stok_setelah' => 8,
            'nama_petugas' => $petugas->name,
            'nama_satwa' => $satwa->nama_satwa,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.petugas.index'))
            ->assertOk()
            ->assertSee('Aktifkan kembali')
            ->assertSee('Hapus Akun Petugas')
            ->assertSee('Tindakan ini tidak dapat dibatalkan.');

        $this->delete(route('admin.petugas.destroy', $petugas))
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $petugas->id]);
        $this->assertDatabaseHas('jadwal_pakan', [
            'id' => $jadwal->id,
            'user_id' => null,
            'petugas' => $petugas->name,
            'catatan_petugas' => 'Laporan historis tetap dipertahankan.',
        ]);
        $this->assertDatabaseHas('pakan_logs', [
            'id' => $log->id,
            'user_id' => null,
            'jadwal_pakan_id' => $jadwal->id,
            'nama_petugas' => $petugas->name,
        ]);
    }

    public function test_account_deletion_rejects_active_pending_admin_self_and_unauthorized_targets(): void
    {
        $admin = $this->createUser('admin');
        $activePetugas = $this->createUser('petugas');
        $inactivePetugas = $this->createUser('petugas');
        $inactivePetugas->forceFill([
            'is_active' => false,
            'approved_at' => now()->subDay(),
        ])->save();
        $pendingPetugas = $this->createUser('petugas');
        $pendingPetugas->forceFill([
            'is_active' => false,
            'approved_at' => null,
        ])->save();
        $otherAdmin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.petugas.index'))
            ->assertOk()
            ->assertDontSee('action="' . route('admin.petugas.destroy', $activePetugas) . '" method="POST"', false)
            ->assertDontSee('action="' . route('admin.petugas.destroy', $pendingPetugas) . '" method="POST"', false)
            ->assertSee('action="' . route('admin.petugas.destroy', $inactivePetugas) . '" method="POST"', false);

        $this->delete(route('admin.petugas.destroy', $activePetugas))
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHasErrors('delete');
        $this->delete(route('admin.petugas.destroy', $pendingPetugas))
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHasErrors('delete');
        $this->delete(route('admin.petugas.destroy', $admin))
            ->assertForbidden();
        $this->delete(route('admin.petugas.destroy', $otherAdmin))
            ->assertNotFound();

        $this->actingAs($this->createUser('petugas'))
            ->delete(route('admin.petugas.destroy', $inactivePetugas))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $activePetugas->id]);
        $this->assertDatabaseHas('users', ['id' => $inactivePetugas->id]);
        $this->assertDatabaseHas('users', ['id' => $pendingPetugas->id]);
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_admin_can_save_and_normalize_a_petugas_whatsapp_number(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');

        $this->actingAs($admin)
            ->patch(route('admin.petugas.phone', $petugas), [
                'nomor_hp' => '0812-3456-7890',
            ])
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHas('success');

        $this->assertSame('6281234567890', $petugas->fresh()->nomor_hp);

        $this->from(route('admin.petugas.index'))
            ->patch(route('admin.petugas.phone', $petugas), [
                'nomor_hp' => 'nomor-tidak-valid',
                'phone_user_id' => $petugas->id,
            ])
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHasErrors('nomor_hp');
        $this->assertSame('6281234567890', $petugas->fresh()->nomor_hp);
    }

    public function test_phone_update_shows_migration_guidance_when_the_column_is_missing(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('nomor_hp');
        });

        $this->actingAs($admin)
            ->from(route('admin.petugas.index'))
            ->patch(route('admin.petugas.phone', $petugas), [
                'nomor_hp' => '0812-3456-7890',
            ])
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHasErrors([
                'nomor_hp' => 'Kolom nomor HP belum tersedia. Jalankan php artisan migrate lalu coba lagi.',
            ]);
    }

    public function test_inactive_petugas_cannot_access_their_dashboard(): void
    {
        $petugas = $this->createUser('petugas');
        $petugas->is_active = false;
        $petugas->save();

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertForbidden();
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }
}

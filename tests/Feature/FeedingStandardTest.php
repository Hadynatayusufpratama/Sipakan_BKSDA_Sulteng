<?php

namespace Tests\Feature;

use App\Models\JadwalPakan;
use App\Models\Pakan;
use App\Models\PorsiStandar;
use App\Models\Satwa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedingStandardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_session_portions_and_compare_planned_to_actual_usage(): void
    {
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa(['berat_kg' => '2.00']);
        $pakan = Pakan::create([
            'nama_pakan' => 'Pelet',
            'satuan' => 'kg',
            'jumlah_stok' => 10,
            'batas_minimum' => 2,
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-03',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Selesai',
            'pakan_id' => $pakan->id,
            'jumlah_pakan' => 3,
        ]);
        JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-04',
            'sesi' => JadwalPakan::SESSION_PAGI,
            'status' => 'Pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.porsi-standar.update', $satwa), [
                'porsi' => [
                    $pakan->id => [
                        'Pagi' => '2.00',
                        'Sore' => '1.50',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.porsi-standar.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('porsi_standars', [
            'satwa_id' => $satwa->id,
            'pakan_id' => $pakan->id,
            'sesi' => 'Pagi',
            'jumlah' => '2.00',
        ]);
        $this->assertDatabaseHas('porsi_standars', [
            'satwa_id' => $satwa->id,
            'pakan_id' => $pakan->id,
            'sesi' => 'Sore',
            'jumlah' => '1.50',
        ]);

        $this->get(route('admin.porsi-standar.index', ['filter_bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Porsi Pagi &amp; Sore', false)
            ->assertSee('Rencana &amp; realisasi', false)
            ->assertSee('2 jadwal')
            ->assertSee('16 kg')
            ->assertSee('3 kg');
    }

    public function test_petugas_cannot_manage_standard_portions(): void
    {
        $this->actingAs($this->createUser('petugas'))
            ->get(route('admin.porsi-standar.index'))
            ->assertForbidden();
    }

    private function createSatwa(array $attributes = []): Satwa
    {
        return Satwa::create(array_merge([
            'nama_satwa' => 'Satwa Porsi',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 2,
            'is_active' => true,
        ], $attributes));
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }
}

<?php

namespace Tests\Feature;

use App\Models\JadwalPakan;
use App\Models\Satwa;
use App\Models\User;
use App\Services\SatwaCheckpointQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PetugasCageLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_qr_lookup_returns_session_status_and_only_the_assigned_officers_task_link(): void
    {
        $this->travelTo(Carbon::parse('2026-11-15 08:00:00', 'Asia/Makassar'));
        $petugas = $this->createUser('petugas');
        $petugasLain = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $pagi = $this->createSchedule($satwa, $petugas, 'Pagi');
        $sore = $this->createSchedule($satwa, $petugasLain, 'Sore');
        $payload = app(SatwaCheckpointQr::class)->payloadFor($satwa);

        $response = $this->actingAs($petugas)
            ->postJson(route('petugas.kandang.lookup'), ['payload' => $payload])
            ->assertOk()
            ->assertJsonPath('kandang_id', $satwa->id)
            ->assertJsonPath('nama_satwa', 'Satwa Lookup')
            ->assertJsonPath('jenis_satwa', 'Mamalia')
            ->assertJsonPath('assigned_to_me_today', true)
            ->assertJsonPath('sessions.0.name', 'Pagi')
            ->assertJsonPath('sessions.0.assigned_to_me', true)
            ->assertJsonPath('sessions.0.task_url', route('petugas.dashboard', ['tab' => 'tugas']).'#task-'.$pagi->id)
            ->assertJsonPath('sessions.1.name', 'Sore')
            ->assertJsonPath('sessions.1.status', 'Ditugaskan ke petugas lain')
            ->assertJsonPath('sessions.1.task_url', null);

        $this->assertSame('Pending', $pagi->fresh()->status);
        $this->assertSame('Pending', $sore->fresh()->status);
        $this->assertNull($pagi->fresh()->checkpoint_at);
        $this->assertEmpty(session("petugas_checkpoint_scans_{$petugas->id}", []));
    }

    public function test_lookup_accepts_numeric_json_and_url_identifiers(): void
    {
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $payloads = [
            (string) $satwa->id,
            'KDG-'.$satwa->id,
            json_encode(['satwa_id' => $satwa->id], JSON_THROW_ON_ERROR),
            'https://example.test/satwa/'.$satwa->id,
            'https://example.test/kandang?id='.$satwa->id,
        ];

        $this->actingAs($petugas);

        foreach ($payloads as $payload) {
            $this->postJson(route('petugas.kandang.lookup'), ['payload' => $payload])
                ->assertOk()
                ->assertJsonPath('kandang_id', $satwa->id);
        }
    }

    public function test_lookup_reports_unknown_or_unparseable_codes_without_changing_checkpoint_rules(): void
    {
        $petugas = $this->createUser('petugas');
        $satwa = $this->createSatwa();
        $this->actingAs($petugas)
            ->postJson(route('petugas.kandang.lookup'), ['payload' => 'KDG-999999'])
            ->assertNotFound()
            ->assertJsonPath('message', 'Kandang tidak ditemukan atau satwa sudah tidak aktif.');

        $this->postJson(route('petugas.kandang.lookup'), ['payload' => 'tidak-dikenal'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kode tidak dikenali. Masukkan ID kandang/satwa atau pindai QR resmi.');

        $this->assertDatabaseHas('satwa', ['id' => $satwa->id]);
    }

    public function test_petugas_navigation_includes_the_scanner_and_manual_fallback(): void
    {
        $this->actingAs($this->createUser('petugas'))
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Pemindai Kandang Satwa')
            ->assertSee('Hentikan kamera')
            ->assertSee('Pindai dari foto')
            ->assertSee('Masukkan ID / kode kandang');
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function createSatwa(): Satwa
    {
        return Satwa::create([
            'nama_satwa' => 'Satwa Lookup',
            'kategori' => 'Mamalia',
            'jumlah_ekor' => 2,
            'is_active' => true,
        ]);
    }

    private function createSchedule(Satwa $satwa, User $petugas, string $session): JadwalPakan
    {
        return JadwalPakan::create([
            'satwa_id' => $satwa->id,
            'user_id' => $petugas->id,
            'petugas' => $petugas->name,
            'tanggal_tugas' => '2026-11-15',
            'sesi' => $session,
            'status' => 'Pending',
        ]);
    }
}

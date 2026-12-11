<?php

namespace Tests\Feature\Api;

use App\Models\Akun;
use App\Models\Kalender;
use App\Models\Leads;
use App\Models\Perumahan;
use App\Models\ReportMarketing;
use App\Models\Rumah;
use App\Models\TipeRumah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The management role sees every data set but cannot change anything.
 */
class ManagementApiTest extends TestCase
{
    use RefreshDatabase;

    private Akun $management;

    private Akun $marketing;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 08:00:00');

        $this->management = Akun::factory()->management()->create(['username' => 'bos']);
        $this->marketing = Akun::factory()->marketing()->create(['nama' => 'Dimas']);

        Sanctum::actingAs($this->management);
    }

    public function test_management_account_logs_in(): void
    {
        $this->postJson('/api/auth/login', ['username' => 'bos', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.akun.role', 'management');
    }

    public function test_management_reads_every_data_set(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti-transfer/contoh.jpg', 'bukti');
        $lead = Leads::factory()->withBuktiTransfer()->create(['id_marketing' => $this->marketing->id, 'status_progres' => 'batal']);
        Leads::factory()->create(['id_marketing' => $this->marketing->id]);
        Rumah::factory()->create(['status' => 'booking', 'id_leads' => $lead->id]);
        ReportMarketing::factory()->create(['id_marketing' => $this->marketing->id]);
        Kalender::factory()->create(['id_marketing' => $this->marketing->id, 'tanggal_kegiatan' => now()->setTime(10, 0)]);

        $this->getJson('/api/management/leads')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/management/leads?status_progres=batal')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/management/leads?id_marketing={$this->marketing->id}")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/management/leads/{$lead->id}")->assertOk()->assertJsonPath('data.id', $lead->id);
        $this->get("/api/management/leads/{$lead->id}/bukti-transfer")->assertOk();
        $this->getJson('/api/management/rumah')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/management/perumahan')->assertOk();
        $this->getJson('/api/management/marketing')->assertOk()->assertJsonPath('data.0.nama', 'Dimas');
        $this->getJson('/api/management/reports')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/management/calendar?from=2026-12-10&to=2026-12-10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.marketing.nama', 'Dimas');
    }

    public function test_management_dashboard_shows_marketing_performance(): void
    {
        $santi = Akun::factory()->marketing()->create(['nama' => 'Santi']);
        Leads::factory()->count(2)->create(['id_marketing' => $this->marketing->id, 'status_keseriusan' => 'validated', 'status_progres' => 'closing', 'tanggal_status' => now()]);
        Leads::factory()->create(['id_marketing' => $this->marketing->id, 'status_progres' => 'batal']);
        Leads::factory()->create(['id_marketing' => $santi->id]);
        Leads::factory()->create();
        Rumah::factory()->create(['status' => 'terjual']);
        Kalender::factory()->create(['id_marketing' => $santi->id, 'tanggal_kegiatan' => now()->setTime(13, 0)]);
        ReportMarketing::factory()->create(['id_marketing' => $santi->id, 'tanggal_report' => now()->toDateString()]);

        $this->getJson('/api/management/dashboard')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.total', 5)
            ->assertJsonPath('data.ringkasan.closing', 2)
            ->assertJsonPath('data.ringkasan.batal', 1)
            ->assertJsonPath('data.unit.terjual', 1)
            ->assertJsonPath('data.jumlah_marketing', 2)
            ->assertJsonPath('data.marketing.0.nama', 'Dimas')
            ->assertJsonPath('data.marketing.0.ringkasan.total', 3)
            ->assertJsonPath('data.marketing.0.ringkasan.closing', 2)
            ->assertJsonPath('data.marketing.0.ringkasan.konversi', 66.7)
            ->assertJsonPath('data.marketing.1.nama', 'Santi')
            ->assertJsonPath('data.marketing.1.agenda_hari_ini', 1)
            ->assertJsonPath('data.marketing.1.laporan', 1)
            ->assertJsonCount(1, 'data.agenda_hari_ini')
            ->assertJsonCount(6, 'data.track_record');

        $this->getJson('/api/management/dashboard?from=2027-01-01')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.total', 0);
    }

    public function test_management_cannot_change_anything(): void
    {
        $lead = Leads::factory()->create(['id_marketing' => $this->marketing->id]);
        $tipe = TipeRumah::factory()->create();

        $this->postJson('/api/management/leads', ['nama_calon' => 'X'])->assertStatus(405);
        $this->deleteJson("/api/management/leads/{$lead->id}")->assertStatus(405);

        $this->postJson('/api/admin/leads', ['id_tipe' => $tipe->id, 'nama_calon' => 'X', 'no_telp' => '081200000000'])->assertForbidden();
        $this->postJson("/api/admin/leads/{$lead->id}/assign", ['id_marketing' => $this->marketing->id])->assertForbidden();
        $this->postJson("/api/admin/leads/{$lead->id}/validate", ['is_valid' => false])->assertForbidden();
        $this->putJson('/api/admin/rumah/1', ['status' => 'terjual'])->assertForbidden();
        $this->postJson('/api/admin/perumahan', ['nama_perumahan' => 'X'])->assertForbidden();
        $this->deleteJson('/api/admin/perumahan/'.Perumahan::factory()->create()->id)->assertForbidden();
        $this->patchJson("/api/marketing/leads/{$lead->id}/status", ['status_progres' => 'batal'])->assertForbidden();
        $this->getJson('/api/admin/dashboard')->assertForbidden();

        $this->assertSame('pending', $lead->fresh()->status_keseriusan->value);
        $this->assertSame(1, Leads::count());
    }

    public function test_other_roles_cannot_open_management_endpoints(): void
    {
        foreach ([Akun::factory()->admin()->create(), $this->marketing, Akun::factory()->leads()->create()] as $akun) {
            Sanctum::actingAs($akun);
            $this->getJson('/api/management/dashboard')->assertForbidden();
        }
    }

    public function test_admin_creates_and_lists_management_accounts(): void
    {
        Sanctum::actingAs(Akun::factory()->admin()->create());

        $this->postJson('/api/admin/management', ['username' => 'pimpinan', 'password' => 'rahasia123', 'nama' => 'Pak Bos', 'no_telp' => '+62 812-0000-1111'])
            ->assertCreated()
            ->assertJsonPath('data.role', 'management')
            ->assertJsonPath('data.no_telp', '081200001111');

        $this->postJson('/api/admin/management', ['username' => 'pimpinan', 'password' => 'rahasia123'])->assertStatus(422);

        $this->getJson('/api/admin/management')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/marketing')->assertOk()->assertJsonCount(1, 'data');
    }
}

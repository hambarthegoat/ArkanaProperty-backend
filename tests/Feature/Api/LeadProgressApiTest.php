<?php

namespace Tests\Feature\Api;

use App\Models\Akun;
use App\Models\Kalender;
use App\Models\Leads;
use App\Models\Rumah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Lead status (progres / closing / batal), portal timeline kept by the
 * marketing, and the marketing performance dashboard.
 */
class LeadProgressApiTest extends TestCase
{
    use RefreshDatabase;

    private Akun $marketing;

    private Akun $akunLeads;

    private Leads $lead;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 08:00:00');

        $this->marketing = Akun::factory()->marketing()->create();
        $this->akunLeads = Akun::factory()->leads()->create();
        $this->lead = Leads::factory()->create([
            'id_marketing' => $this->marketing->id,
            'id_akun_leads' => $this->akunLeads->id,
            'status_keseriusan' => 'validated',
        ]);

        Sanctum::actingAs($this->marketing);
    }

    public function test_new_leads_start_in_progress(): void
    {
        $this->getJson("/api/marketing/leads/{$this->lead->id}")
            ->assertOk()
            ->assertJsonPath('data.status_progres', 'progres')
            ->assertJsonPath('data.status_progres_label', 'Progres')
            ->assertJsonPath('data.sumber', 'website');
    }

    public function test_marketing_marks_lead_closing(): void
    {
        $this->patchJson("/api/marketing/leads/{$this->lead->id}/status", ['status_progres' => 'closing'])
            ->assertOk()
            ->assertJsonPath('data.lead.status_progres', 'closing')
            ->assertJsonPath('data.rumah_dilepas', []);

        $this->assertSame('closing', $this->lead->fresh()->status_progres->value);
        $this->assertNotNull($this->lead->fresh()->tanggal_status);
    }

    public function test_cancelling_needs_a_reason_and_releases_booked_house(): void
    {
        $booked = Rumah::factory()->create(['status' => 'booking', 'id_leads' => $this->lead->id]);
        $sold = Rumah::factory()->create(['status' => 'terjual', 'id_leads' => $this->lead->id]);

        $this->patchJson("/api/marketing/leads/{$this->lead->id}/status", ['status_progres' => 'batal'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['keterangan_status'], 'data');

        $this->patchJson("/api/marketing/leads/{$this->lead->id}/status", [
            'status_progres' => 'batal',
            'keterangan_status' => 'Sudah bayar DP, batal karena pindah kerja.',
        ])
            ->assertOk()
            ->assertJsonPath('data.lead.status_progres', 'batal')
            ->assertJsonPath('data.lead.keterangan_status', 'Sudah bayar DP, batal karena pindah kerja.')
            ->assertJsonPath('data.rumah_dilepas', [$booked->kode_rumah]);

        $this->assertSame('tersedia', $booked->fresh()->status->value);
        $this->assertNull($booked->fresh()->id_leads);
        $this->assertSame('terjual', $sold->fresh()->status->value);
        $this->assertSame($this->lead->id, $sold->fresh()->id_leads);
    }

    public function test_pending_lead_cannot_close_but_can_cancel(): void
    {
        $pending = Leads::factory()->create(['id_marketing' => $this->marketing->id]);

        $this->patchJson("/api/marketing/leads/{$pending->id}/status", ['status_progres' => 'closing'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Lead harus tervalidasi admin sebelum ditandai closing.');

        $this->patchJson("/api/marketing/leads/{$pending->id}/status", ['status_progres' => 'batal', 'keterangan_status' => 'Tidak jadi.'])
            ->assertOk();
    }

    public function test_rejected_or_foreign_lead_status_cannot_be_changed(): void
    {
        $rejected = Leads::factory()->create(['id_marketing' => $this->marketing->id, 'status_keseriusan' => 'rejected']);
        $foreign = Leads::factory()->create(['id_marketing' => Akun::factory()->marketing()->create()->id, 'status_keseriusan' => 'validated']);

        $this->patchJson("/api/marketing/leads/{$rejected->id}/status", ['status_progres' => 'batal', 'keterangan_status' => 'x'])->assertStatus(422);
        $this->patchJson("/api/marketing/leads/{$foreign->id}/status", ['status_progres' => 'closing'])->assertNotFound();
        $this->patchJson("/api/marketing/leads/{$this->lead->id}/status", ['status_progres' => 'selesai'])->assertStatus(422);

        Sanctum::actingAs(Akun::factory()->admin()->create());
        $this->patchJson("/api/marketing/leads/{$this->lead->id}/status", ['status_progres' => 'closing'])->assertForbidden();
    }

    public function test_marketing_list_filters_by_status_progres(): void
    {
        Leads::factory()->create(['id_marketing' => $this->marketing->id, 'status_progres' => 'batal']);

        $this->getJson('/api/marketing/leads?status_progres=batal')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/marketing/leads?status_progres=progres')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->lead->id);
    }

    public function test_marketing_updates_timeline_shown_on_portal(): void
    {
        $this->getJson("/api/marketing/leads/{$this->lead->id}")
            ->assertJsonPath('data.timeline.3.key', 'booking')
            ->assertJsonPath('data.timeline.3.selesai', false)
            ->assertJsonPath('data.timeline.3.diatur_marketing', false);

        $this->putJson("/api/marketing/leads/{$this->lead->id}/timeline", [
            'tahapan' => [
                ['tahap' => 'booking', 'selesai' => true, 'tanggal' => '2026-12-05', 'catatan' => 'Booking fee diterima.'],
                ['tahap' => 'marketing', 'selesai' => false],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.timeline.3.selesai', true)
            ->assertJsonPath('data.timeline.3.catatan', 'Booking fee diterima.')
            ->assertJsonPath('data.timeline.2.selesai', false);

        Sanctum::actingAs($this->akunLeads);

        $this->getJson('/api/leads/profile')
            ->assertOk()
            ->assertJsonPath('data.timeline.1.judul', 'Verifikasi Bukti Transfer')
            ->assertJsonPath('data.timeline.2.key', 'marketing')
            ->assertJsonPath('data.timeline.2.status', 'current')
            ->assertJsonPath('data.timeline.3.status', 'completed')
            ->assertJsonPath('data.timeline.3.catatan', 'Booking fee diterima.')
            ->assertJsonPath('data.timeline.3.tanggal', fn ($date) => str_starts_with($date, '2026-12-05'))
            ->assertJsonPath('data.timeline.4.status', 'upcoming');
    }

    public function test_timeline_step_done_without_date_gets_today_and_undone_loses_it(): void
    {
        $this->putJson("/api/marketing/leads/{$this->lead->id}/timeline", ['tahapan' => [['tahap' => 'terjual', 'selesai' => true]]])
            ->assertOk()
            ->assertJsonPath('data.timeline.4.tanggal', fn ($date) => str_starts_with($date, '2026-12-10'));

        $this->putJson("/api/marketing/leads/{$this->lead->id}/timeline", ['tahapan' => [['tahap' => 'terjual', 'selesai' => false, 'tanggal' => '2026-12-01']]])
            ->assertOk()
            ->assertJsonPath('data.timeline.4.tanggal', null);
    }

    public function test_timeline_validation_and_pending_leads(): void
    {
        $pending = Leads::factory()->create(['id_marketing' => $this->marketing->id]);

        $this->putJson("/api/marketing/leads/{$pending->id}/timeline", ['tahapan' => [['tahap' => 'booking', 'selesai' => true]]])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Timeline hanya bisa diperbarui untuk lead yang sudah tervalidasi.');

        $this->putJson("/api/marketing/leads/{$this->lead->id}/timeline", ['tahapan' => [['tahap' => 'lunas', 'selesai' => true]]])
            ->assertStatus(422);
        $this->putJson("/api/marketing/leads/{$this->lead->id}/timeline", ['tahapan' => []])
            ->assertStatus(422);
    }

    public function test_marketing_dashboard_summary_filters_and_agenda(): void
    {
        Leads::factory()->create(['id_marketing' => $this->marketing->id, 'status_keseriusan' => 'validated', 'status_progres' => 'closing', 'tanggal_status' => now()->subDays(3)]);
        Leads::factory()->create(['id_marketing' => $this->marketing->id, 'status_progres' => 'batal', 'tanggal_status' => now()->subDay()]);
        $old = Leads::factory()->create(['id_marketing' => $this->marketing->id, 'status_progres' => 'closing']);
        $old->forceFill(['created_at' => now()->subMonths(2)])->save();
        Leads::factory()->create(['id_marketing' => Akun::factory()->marketing()->create()->id, 'status_progres' => 'closing']);

        Kalender::factory()->create(['id_marketing' => $this->marketing->id, 'id_leads' => $this->akunLeads->id, 'judul' => 'Closing Hari Ini', 'jenis' => 'closing', 'tanggal_kegiatan' => now()->setTime(14, 0)]);
        Kalender::factory()->create(['id_marketing' => $this->marketing->id, 'id_leads' => $this->akunLeads->id, 'judul' => 'Survey Besok', 'tanggal_kegiatan' => now()->addDay()->setTime(9, 0)]);
        Kalender::factory()->create(['id_leads' => $this->akunLeads->id, 'judul' => 'Agenda Marketing Lain', 'tanggal_kegiatan' => now()->setTime(10, 0)]);

        $this->getJson('/api/marketing/dashboard')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.total', 4)
            ->assertJsonPath('data.ringkasan.closing', 2)
            ->assertJsonPath('data.ringkasan.batal', 1)
            ->assertJsonPath('data.ringkasan.progres', 1)
            ->assertJsonPath('data.ringkasan.konversi', 50)
            ->assertJsonCount(6, 'data.track_record')
            ->assertJsonPath('data.track_record.5.bulan', '2026-12')
            ->assertJsonPath('data.track_record.5.closing', 1)
            ->assertJsonPath('data.track_record.5.batal', 1)
            ->assertJsonPath('data.track_record.3.leads', 1)
            ->assertJsonCount(4, 'data.leads')
            ->assertJsonPath('data.agenda.tanggal', '2026-12-10')
            ->assertJsonCount(1, 'data.agenda.hari_ini')
            ->assertJsonPath('data.agenda.hari_ini.0.judul', 'Closing Hari Ini')
            ->assertJsonPath('data.agenda.hari_ini.0.jenis', 'closing')
            ->assertJsonCount(1, 'data.agenda.mendatang');

        $this->getJson('/api/marketing/dashboard?from=2026-12-01&to=2026-12-31&status_progres=closing')
            ->assertOk()
            ->assertJsonPath('data.periode.from', '2026-12-01')
            ->assertJsonPath('data.ringkasan.total', 3)
            ->assertJsonPath('data.ringkasan.closing', 1)
            ->assertJsonCount(1, 'data.leads');

        $this->getJson('/api/marketing/dashboard?tanggal=2026-12-11')
            ->assertOk()
            ->assertJsonPath('data.agenda.hari_ini.0.judul', 'Survey Besok');

        $this->getJson('/api/marketing/dashboard?from=2026-12-10&to=2026-12-01')->assertStatus(422);
    }
}

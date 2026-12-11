<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Filament\Resources\Leads\Pages\CreateLeads;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Marketing\Pages\CreateMarketing;
use App\Filament\Resources\Rumah\Pages\CreateRumah;
use App\Filament\Resources\Rumah\Pages\EditRumah;
use App\Models\Akun;
use App\Models\Kalender;
use App\Models\Leads;
use App\Models\ReportMarketing;
use App\Models\Rumah;
use App\Models\TipeRumah;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private Akun $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Akun::factory()->admin()->create(['username' => 'admin']);
        Filament::setCurrentPanel('admin');
    }

    public function test_guest_is_redirected_to_panel_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Username');
    }

    public function test_admin_can_log_in_with_username(): void
    {
        Livewire::test(Login::class)
            ->set('data.username', 'admin')
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($this->admin, 'admin');
    }

    public function test_wrong_password_shows_error_on_username(): void
    {
        Livewire::test(Login::class)
            ->set('data.username', 'admin')
            ->set('data.password', 'salah')
            ->call('authenticate')
            ->assertHasErrors(['data.username']);
    }

    public function test_marketing_account_cannot_open_panel(): void
    {
        $this->actingAs(Akun::factory()->marketing()->create(), 'admin')
            ->get('/admin')
            ->assertForbidden();
    }

    #[DataProvider('panelPages')]
    public function test_admin_can_open_panel_pages(string $uri): void
    {
        $lead = Leads::factory()->withBuktiTransfer()->create();
        Rumah::factory()->create(['status' => 'booking', 'id_leads' => $lead->id]);
        ReportMarketing::factory()->create(['id_leads' => $lead->id]);
        Kalender::factory()->create();

        $this->actingAs($this->admin, 'admin')
            ->get(str_replace('{lead}', (string) $lead->id, $uri))
            ->assertOk();
    }

    public static function panelPages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'perumahan' => ['/admin/perumahan'],
            'perumahan create' => ['/admin/perumahan/create'],
            'rumah' => ['/admin/rumah'],
            'rumah create' => ['/admin/rumah/create'],
            'leads' => ['/admin/leads'],
            'lead create' => ['/admin/leads/create'],
            'lead edit' => ['/admin/leads/{lead}/edit'],
            'marketing' => ['/admin/marketing'],
            'marketing create' => ['/admin/marketing/create'],
            'reports' => ['/admin/reports'],
            'agenda' => ['/admin/agenda'],
        ];
    }

    public function test_admin_creates_lead_manually_with_chosen_house_type(): void
    {
        $this->actingAs($this->admin, 'admin');
        $tipe = TipeRumah::factory()->create();
        $marketing = Akun::factory()->marketing()->create();

        Livewire::test(CreateLeads::class)
            ->fillForm([
                'nama_calon' => 'Walk-in Budi',
                'no_telp' => '+62 812-1111-2222',
                'id_tipe' => $tipe->id,
                'pesan' => 'Datang langsung ke kantor.',
                'id_marketing' => $marketing->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lead = Leads::where('nama_calon', 'Walk-in Budi')->firstOrFail();
        $this->assertSame($tipe->id, $lead->id_tipe);
        $this->assertSame($tipe->id_perumahan, $lead->id_perumahan);
        $this->assertSame('081211112222', $lead->no_telp);
        $this->assertSame('admin', $lead->sumber->value);
        $this->assertSame('pending', $lead->status_keseriusan->value);
        $this->assertSame($marketing->id, $lead->id_marketing);
    }

    public function test_validate_action_creates_portal_account(): void
    {
        $this->actingAs($this->admin, 'admin');
        $marketing = Akun::factory()->marketing()->create();
        $lead = Leads::factory()->withBuktiTransfer()->create(['no_telp' => '081234567890']);

        Livewire::test(ListLeads::class)
            ->callAction(TestAction::make('validasi')->table($lead), data: ['id_marketing' => $marketing->id])
            ->assertHasNoFormErrors()
            ->assertNotified('Lead tervalidasi');

        $lead->refresh();
        $this->assertSame('validated', $lead->status_keseriusan->value);
        $this->assertSame($marketing->id, $lead->id_marketing);
        $this->assertDatabaseHas('tb_akun', ['username' => '081234567890', 'role' => 'leads']);
    }

    public function test_assign_action_hands_pending_lead_to_marketing(): void
    {
        $this->actingAs($this->admin, 'admin');
        $marketing = Akun::factory()->marketing()->create();
        $lead = Leads::factory()->create();

        Livewire::test(ListLeads::class)
            ->callAction(TestAction::make('tugaskan')->table($lead), data: ['id_marketing' => $marketing->id])
            ->assertHasNoFormErrors()
            ->assertNotified('Lead ditugaskan ke marketing');

        $lead->refresh();
        $this->assertSame($marketing->id, $lead->id_marketing);
        $this->assertSame('pending', $lead->status_keseriusan->value);
    }

    public function test_assign_action_is_hidden_once_validated(): void
    {
        $this->actingAs($this->admin, 'admin');
        $lead = Leads::factory()->create(['status_keseriusan' => 'validated']);

        Livewire::test(ListLeads::class)
            ->assertActionHidden(TestAction::make('tugaskan')->table($lead));
    }

    public function test_validate_action_without_bukti_transfer_is_refused(): void
    {
        $this->actingAs($this->admin, 'admin');
        $marketing = Akun::factory()->marketing()->create();
        $lead = Leads::factory()->create();

        Livewire::test(ListLeads::class)
            ->callAction(TestAction::make('validasi')->table($lead), data: ['id_marketing' => $marketing->id])
            ->assertNotified('Validasi gagal');

        $this->assertSame('pending', $lead->fresh()->status_keseriusan->value);
    }

    public function test_create_marketing_account_in_panel(): void
    {
        $this->actingAs($this->admin, 'admin');

        Livewire::test(CreateMarketing::class)
            ->fillForm(['nama' => 'Rina', 'username' => 'rina', 'no_telp' => '+62 812-9999-0001', 'password' => 'rahasia123'])
            ->call('create')
            ->assertHasNoFormErrors();

        $akun = Akun::where('username', 'rina')->firstOrFail();
        $this->assertSame('marketing', $akun->role);
        $this->assertSame('081299990001', $akun->no_telp);
        $this->assertTrue(Hash::check('rahasia123', $akun->password));
    }

    public function test_create_marketing_account_rejects_duplicate_username(): void
    {
        $this->actingAs($this->admin, 'admin');
        Akun::factory()->marketing()->create(['username' => 'rina']);

        Livewire::test(CreateMarketing::class)
            ->fillForm(['nama' => 'Rina 2', 'username' => 'rina', 'password' => 'rahasia123'])
            ->call('create')
            ->assertHasFormErrors(['username']);
    }

    public function test_reject_action(): void
    {
        $this->actingAs($this->admin, 'admin');
        $lead = Leads::factory()->create();

        Livewire::test(ListLeads::class)
            ->callAction(TestAction::make('tolak')->table($lead));

        $this->assertSame('rejected', $lead->fresh()->status_keseriusan->value);
    }

    public function test_setting_rumah_available_releases_buyer(): void
    {
        $this->actingAs($this->admin, 'admin');
        $lead = Leads::factory()->create();
        $rumah = Rumah::factory()->create(['status' => 'booking', 'id_leads' => $lead->id]);
        $kode = $rumah->kode_rumah;

        Livewire::test(EditRumah::class, ['record' => $rumah->getRouteKey()])
            ->fillForm(['status' => 'tersedia'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($rumah->fresh()->id_leads);
        $this->assertSame($kode, $rumah->fresh()->kode_rumah);
    }

    public function test_panel_creates_houses_on_a_kavling_with_unique_codes(): void
    {
        $this->actingAs($this->admin, 'admin');
        $tipe = TipeRumah::factory()->create();

        Livewire::test(CreateRumah::class)
            ->fillForm(['id_tipe' => $tipe->id, 'blok' => 'Blok C', 'nomor_kavling' => 'C-07', 'jumlah_rumah' => 2, 'status' => 'tersedia'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, Rumah::count());
        $this->assertSame(1, Rumah::query()->distinct()->count('id_kavling'));
        $this->assertCount(2, Rumah::pluck('kode_rumah')->unique());
    }
}

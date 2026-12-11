<?php

namespace Tests\Feature\Api;

use App\Models\Akun;
use App\Models\Kavling;
use App\Models\Leads;
use App\Models\Perumahan;
use App\Models\Rumah;
use App\Models\TipeRumah;
use App\Support\KodeRumah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RumahTest extends TestCase
{
    use RefreshDatabase;

    private TipeRumah $tipe;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(Akun::factory()->admin()->create());
        $this->tipe = TipeRumah::factory()->create([
            'id_perumahan' => Perumahan::factory()->create(['nama_perumahan' => 'Arkana Residence Mayangan'])->id,
        ]);
    }

    private function add(array $data, ?TipeRumah $tipe = null)
    {
        return $this->postJson('/api/admin/tipe-rumah/'.($tipe ?? $this->tipe)->id.'/rumah', $data);
    }

    public function test_a_house_gets_a_unique_code(): void
    {
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01'])
            ->assertCreated()
            ->assertJsonPath('data.kode_rumah', 'ARM-A01-1')
            ->assertJsonPath('data.label', 'ARM-A01-1')
            ->assertJsonPath('data.blok', 'Blok A')
            ->assertJsonPath('data.nomor_kavling', 'A-01')
            ->assertJsonPath('data.nomor_rumah', 1)
            ->assertJsonPath('data.jumlah_dibuat', 1);

        $this->assertSame(1, Kavling::count());
        $this->assertSame(1, Rumah::count());
        $this->assertNotNull(Kavling::first()->id_blok);
    }

    public function test_one_kavling_can_hold_several_houses_each_with_own_code(): void
    {
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'jumlah_rumah' => 3])
            ->assertCreated()
            ->assertJsonPath('data.jumlah_dibuat', 3)
            ->assertJsonPath('data.kode_dibuat', ['ARM-A01-1', 'ARM-A01-2', 'ARM-A01-3']);

        $this->assertSame(1, Kavling::count());
        $this->assertSame([1, 2, 3], Rumah::orderBy('id')->pluck('nomor_rumah')->all());
    }

    public function test_adding_houses_to_an_existing_kavling_continues_numbering(): void
    {
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'jumlah_rumah' => 2])->assertCreated();
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'jumlah_rumah' => 2])->assertCreated();

        $this->assertSame(1, Kavling::count());
        $this->assertSame(['ARM-A01-1', 'ARM-A01-2', 'ARM-A01-3', 'ARM-A01-4'], Rumah::orderBy('id')->pluck('kode_rumah')->all());
    }

    public function test_same_number_in_another_block_or_project_is_a_different_kavling_with_unique_codes(): void
    {
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => '01'])->assertCreated();
        $this->add(['blok' => 'Blok B', 'nomor_kavling' => '01'])->assertCreated();
        $this->add(['nomor_kavling' => '01'])->assertCreated();
        $otherProject = TipeRumah::factory()->create(['id_perumahan' => Perumahan::factory()->create(['nama_perumahan' => 'Arkana Raya Mas'])->id]);
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => '01'], $otherProject)->assertCreated();

        $this->assertSame(4, Kavling::count());
        $kode = Rumah::pluck('kode_rumah');
        $this->assertCount(4, $kode->unique());
    }

    public function test_houses_of_other_type_can_share_the_kavling(): void
    {
        $other = TipeRumah::factory()->create(['id_perumahan' => $this->tipe->id_perumahan]);

        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01'])->assertCreated();
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01'], $other)->assertCreated()->assertJsonPath('data.nomor_rumah', 2);

        $this->assertSame(1, Kavling::count());
        $this->assertSame([$this->tipe->id, $other->id], Rumah::orderBy('id')->pluck('id_tipe')->all());
    }

    public function test_house_count_is_validated(): void
    {
        $this->add(['nomor_kavling' => 'A-01', 'jumlah_rumah' => 0])->assertStatus(422)->assertJsonStructure(['data' => ['jumlah_rumah']]);
        $this->add(['nomor_kavling' => 'A-01', 'jumlah_rumah' => 21])->assertStatus(422);
        $this->add(['nomor_kavling' => 'A-01', 'jumlah_rumah' => 'abc'])->assertStatus(422);
        $this->add(['blok' => 'Blok A'])->assertStatus(422)->assertJsonStructure(['data' => ['nomor_kavling']]);
        $this->postJson('/api/admin/tipe-rumah/999999/rumah', ['nomor_kavling' => 'A-01'])->assertNotFound();

        $this->assertSame(0, Rumah::count());
    }

    public function test_each_house_has_its_own_status_and_buyer(): void
    {
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'jumlah_rumah' => 2])->assertCreated();
        [$first, $second] = Rumah::orderBy('id')->get()->all();
        $lead = Leads::factory()->create(['nama_calon' => 'Ahmad Rizky']);

        $this->putJson("/api/admin/rumah/{$first->id}", ['status' => 'terjual', 'id_leads' => $lead->id])->assertOk();

        $this->assertSame('terjual', $first->fresh()->status->value);
        $this->assertSame($lead->id, $first->fresh()->id_leads);
        $this->assertSame('tersedia', $second->fresh()->status->value);
        $this->assertNull($second->fresh()->id_leads);

        $this->getJson('/api/admin/rumah?id_perumahan='.$this->tipe->id_perumahan)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.kode_rumah', 'ARM-A01-1')
            ->assertJsonPath('data.1.kode_rumah', 'ARM-A01-2');

        $this->getJson('/api/admin/rumah?search=ARM-A01-2')->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/rumah?blok=Blok A&status=terjual')->assertJsonCount(1, 'data');
    }

    public function test_house_code_does_not_change_on_update(): void
    {
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01'])->assertCreated();
        $rumah = Rumah::first();

        $this->putJson("/api/admin/rumah/{$rumah->id}", ['status' => 'booking', 'kode_rumah' => 'XXX'])->assertOk()
            ->assertJsonPath('data.kode_rumah', 'ARM-A01-1');
        $this->putJson('/api/admin/rumah/999999', ['status' => 'booking'])->assertNotFound();
    }

    public function test_houses_are_counted_as_units_in_perumahan_stats(): void
    {
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'jumlah_rumah' => 3])->assertCreated();
        Rumah::first()->update(['status' => 'booking']);

        $this->getJson('/api/admin/perumahan')
            ->assertOk()
            ->assertJsonPath('data.0.unit.total', 3)
            ->assertJsonPath('data.0.unit.tersedia', 2)
            ->assertJsonPath('data.0.unit.booking', 1);
    }

    public function test_public_tipe_detail_lists_each_house_with_its_code(): void
    {
        $this->add(['blok' => 'Blok A', 'nomor_kavling' => 'A-01', 'jumlah_rumah' => 2])->assertCreated();

        $this->getJson("/api/public/tipe-rumah/{$this->tipe->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.rumah')
            ->assertJsonPath('data.rumah.1.kode_rumah', 'ARM-A01-2')
            ->assertJsonPath('data.unit_tersedia', 2);
    }

    public function test_code_prefix_uses_project_initials(): void
    {
        $this->assertSame('ARM', KodeRumah::prefix('Arkana Residence Mayangan'));
        $this->assertSame('SHP2', KodeRumah::prefix('Scandinavian Hill Phase 2'));
        $this->assertSame('APK', KodeRumah::prefix('  Arkana   Premium Kanigaran '));
    }
}

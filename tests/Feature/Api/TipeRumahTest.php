<?php

namespace Tests\Feature\Api;

use App\Models\Akun;
use App\Models\Leads;
use App\Models\Perumahan;
use App\Models\Rumah;
use App\Models\TipeRumah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TipeRumahTest extends TestCase
{
    use RefreshDatabase;

    private Perumahan $perumahan;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(Akun::factory()->admin()->create());
        $this->perumahan = Perumahan::factory()->create();
    }

    private function tipe(array $override = []): array
    {
        return [
            'nama_tipe' => 'Tipe 45/84',
            'jenis_rumah' => 'premium',
            'harga' => 285000000,
            'dp' => 15000000,
            'cicilan' => 1900000,
            'luas_tanah' => 84,
            'luas_bangunan' => 45,
            'kamar_tidur' => 2,
            'kamar_mandi' => 1,
            'spesifikasi' => '2 KT, 1 KM, Carport',
            ...$override,
        ];
    }

    public function test_one_project_can_have_several_house_types(): void
    {
        $this->postJson("/api/admin/perumahan/{$this->perumahan->id}/tipe-rumah", $this->tipe(['nama_tipe' => 'Tipe 36/60', 'jenis_rumah' => 'subsidi', 'harga' => 162000000]))
            ->assertCreated()
            ->assertJsonPath('data.nama_tipe', 'Tipe 36/60')
            ->assertJsonPath('data.jenis_rumah', 'subsidi')
            ->assertJsonPath('data.jumlah_rumah', 0);
        $this->postJson("/api/admin/perumahan/{$this->perumahan->id}/tipe-rumah", $this->tipe())->assertCreated();

        $this->assertSame(2, $this->perumahan->tipeRumah()->count());

        $this->getJson('/api/admin/perumahan')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.tipe_rumah')
            ->assertJsonPath('data.0.tipe_rumah.0.nama_tipe', 'Tipe 36/60')
            ->assertJsonPath('data.0.tipe_rumah.1.nama_tipe', 'Tipe 45/84');
    }

    public function test_store_validates_and_checks_project(): void
    {
        $this->postJson("/api/admin/perumahan/{$this->perumahan->id}/tipe-rumah", [])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['nama_tipe', 'jenis_rumah', 'harga']]);
        $this->postJson("/api/admin/perumahan/{$this->perumahan->id}/tipe-rumah", $this->tipe(['jenis_rumah' => 'villa']))->assertStatus(422);
        $this->postJson("/api/admin/perumahan/{$this->perumahan->id}/tipe-rumah", $this->tipe(['harga' => -1]))->assertStatus(422);
        $this->postJson('/api/admin/perumahan/999999/tipe-rumah', $this->tipe())->assertNotFound();
    }

    public function test_store_and_update_with_image(): void
    {
        Storage::fake('public');

        $id = $this->post("/api/admin/perumahan/{$this->perumahan->id}/tipe-rumah", $this->tipe(['gambar' => UploadedFile::fake()->image('a.jpg')]), ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $lama = TipeRumah::find($id)->gambar;
        Storage::disk('public')->assertExists($lama);

        $this->post("/api/admin/tipe-rumah/{$id}", ['_method' => 'PUT', 'harga' => 290000000, 'gambar' => UploadedFile::fake()->image('b.jpg')], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.harga', 290000000)
            ->assertJsonPath('data.nama_tipe', 'Tipe 45/84');

        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists(TipeRumah::find($id)->gambar);
    }

    public function test_update_changes_only_sent_fields(): void
    {
        $tipe = TipeRumah::factory()->create(['id_perumahan' => $this->perumahan->id, 'nama_tipe' => 'Tipe 36/60', 'harga' => 162000000]);

        $this->putJson("/api/admin/tipe-rumah/{$tipe->id}", ['nama_tipe' => 'Tipe 36/72', 'cicilan' => 950000])
            ->assertOk()
            ->assertJsonPath('data.nama_tipe', 'Tipe 36/72')
            ->assertJsonPath('data.cicilan', 950000)
            ->assertJsonPath('data.harga', 162000000);

        $this->putJson("/api/admin/tipe-rumah/{$tipe->id}", ['nama_tipe' => ''])->assertStatus(422);
        $this->putJson('/api/admin/tipe-rumah/999999', ['nama_tipe' => 'X'])->assertNotFound();
    }

    public function test_type_with_booked_or_sold_houses_cannot_be_deleted(): void
    {
        $tipe = TipeRumah::factory()->create(['id_perumahan' => $this->perumahan->id, 'nama_tipe' => 'Tipe 36/60']);
        Rumah::factory()->create(['id_tipe' => $tipe->id, 'status' => 'booking', 'id_leads' => Leads::factory()->create()->id]);

        $this->deleteJson("/api/admin/tipe-rumah/{$tipe->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tipe 36/60 memiliki 1 rumah booking atau terjual sehingga tidak bisa dihapus.');
        $this->assertDatabaseHas('tb_tipe_rumah', ['id' => $tipe->id]);
    }

    public function test_type_with_only_available_houses_is_deleted_with_them(): void
    {
        $tipe = TipeRumah::factory()->create(['id_perumahan' => $this->perumahan->id]);
        $rumah = Rumah::factory()->create(['id_tipe' => $tipe->id, 'status' => 'tersedia']);

        $this->deleteJson("/api/admin/tipe-rumah/{$tipe->id}")->assertOk();

        $this->assertDatabaseMissing('tb_tipe_rumah', ['id' => $tipe->id]);
        $this->assertDatabaseMissing('tb_rumah', ['id' => $rumah->id]);
        $this->deleteJson('/api/admin/tipe-rumah/999999')->assertNotFound();
    }

    public function test_type_endpoints_are_admin_only(): void
    {
        $tipe = TipeRumah::factory()->create(['id_perumahan' => $this->perumahan->id]);
        Sanctum::actingAs(Akun::factory()->marketing()->create());

        $this->postJson("/api/admin/perumahan/{$this->perumahan->id}/tipe-rumah", $this->tipe())->assertForbidden();
        $this->putJson("/api/admin/tipe-rumah/{$tipe->id}", ['nama_tipe' => 'X'])->assertForbidden();
        $this->deleteJson("/api/admin/tipe-rumah/{$tipe->id}")->assertForbidden();
    }
}

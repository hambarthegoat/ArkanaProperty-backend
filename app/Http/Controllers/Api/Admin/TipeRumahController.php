<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\JenisRumah;
use App\Enums\RumahStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TipeRumahResource;
use App\Models\Perumahan;
use App\Models\TipeRumah;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * House types of a project: one project can have many types (subsidi and
 * premium, different sizes and prices).
 */
class TipeRumahController extends Controller
{
    use ApiResponse;

    public function store(Request $request, string $idPerumahan)
    {
        $perumahan = Perumahan::find($idPerumahan);

        if (! $perumahan) {
            return $this->error('Perumahan not found', 404);
        }

        $validated = $request->validate($this->rules(true));
        $data = collect($validated)->except('gambar')->all();
        $data['gambar'] = $request->file('gambar')?->store('tipe-rumah', 'public');

        $tipe = $perumahan->tipeRumah()->create($data);

        return $this->success(new TipeRumahResource($tipe->loadCount('rumah')->load('perumahan')), 'Tipe rumah berhasil ditambahkan', 201);
    }

    /**
     * File uploads must be sent as POST with `_method=PUT` because PHP does
     * not parse multipart PUT bodies.
     */
    public function update(Request $request, string $id)
    {
        $tipe = TipeRumah::find($id);

        if (! $tipe) {
            return $this->error('Tipe rumah not found', 404);
        }

        $validated = $request->validate($this->rules(false));
        $data = collect($validated)->except('gambar')->all();
        $old = $tipe->gambar;

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('tipe-rumah', 'public');
        }

        $tipe->update($data);

        if (isset($data['gambar'])) {
            TipeRumah::deleteGambarFile($old);
        }

        return $this->success(new TipeRumahResource($tipe->loadCount('rumah')->load('perumahan')), 'Tipe rumah berhasil diperbarui');
    }

    /**
     * Deleting a type also removes its houses, so it is refused while any
     * of them is booked or sold.
     */
    public function destroy(string $id)
    {
        $tipe = TipeRumah::find($id);

        if (! $tipe) {
            return $this->error('Tipe rumah not found', 404);
        }

        $terpakai = $tipe->rumah()->whereIn('status', [RumahStatus::Booking, RumahStatus::Terjual])->count();

        if ($terpakai > 0) {
            return $this->error("{$tipe->nama_tipe} memiliki {$terpakai} rumah booking atau terjual sehingga tidak bisa dihapus.", 422);
        }

        $gambar = $tipe->gambar;
        $tipe->delete();
        TipeRumah::deleteGambarFile($gambar);

        return $this->success(null, 'Tipe rumah berhasil dihapus');
    }

    private function rules(bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes|required';

        return [
            'nama_tipe' => "{$required}|string|max:255",
            'jenis_rumah' => [...explode('|', $required), Rule::enum(JenisRumah::class)],
            'harga' => "{$required}|numeric|min:0",
            'dp' => 'sometimes|nullable|numeric|min:0',
            'cicilan' => 'sometimes|nullable|numeric|min:0',
            'luas_tanah' => 'sometimes|nullable|integer|min:0',
            'luas_bangunan' => 'sometimes|nullable|integer|min:0',
            'kamar_tidur' => 'sometimes|nullable|integer|min:0',
            'kamar_mandi' => 'sometimes|nullable|integer|min:0',
            'spesifikasi' => 'sometimes|nullable|string',
            'gambar' => 'nullable|image|max:5120',
        ];
    }
}

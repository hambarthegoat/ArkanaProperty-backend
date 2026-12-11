<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RumahStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RumahResource;
use App\Models\Rumah;
use App\Models\TipeRumah;
use App\Services\RumahService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RumahController extends Controller
{
    use ApiResponse;

    private const RELATIONS = ['kavling.blok', 'tipeRumah.perumahan', 'leads'];

    public function index(Request $request)
    {
        $request->validate([
            'id_perumahan' => 'nullable|integer',
            'id_tipe' => 'nullable|integer',
            'blok' => 'nullable|string|max:50',
            'status' => ['nullable', Rule::enum(RumahStatus::class)],
            'search' => 'nullable|string|max:100',
        ]);

        $rumah = Rumah::query()
            ->with(self::RELATIONS)
            ->join('tb_kavling', 'tb_kavling.id', '=', 'tb_rumah.id_kavling')
            ->leftJoin('tb_blok', 'tb_blok.id', '=', 'tb_kavling.id_blok')
            ->select('tb_rumah.*')
            ->when($request->filled('id_perumahan'), fn ($q) => $q->where('tb_kavling.id_perumahan', $request->id_perumahan))
            ->when($request->filled('id_tipe'), fn ($q) => $q->where('tb_rumah.id_tipe', $request->id_tipe))
            ->when($request->filled('blok'), fn ($q) => $q->where('tb_blok.nama', $request->blok))
            ->when($request->filled('status'), fn ($q) => $q->where('tb_rumah.status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($q) use ($request) {
                    $q->whereLike('tb_rumah.kode_rumah', '%'.$request->search.'%')
                        ->orWhereLike('tb_kavling.nomor_kavling', '%'.$request->search.'%')
                        ->orWhereHas('leads', fn ($l) => $l->whereLike('nama_calon', '%'.$request->search.'%'));
                });
            })
            ->orderBy('tb_blok.nama')
            ->orderBy('tb_kavling.nomor_kavling')
            ->orderBy('tb_rumah.nomor_rumah')
            ->get();

        return $this->success(RumahResource::collection($rumah), 'Rumah list retrieved successfully');
    }

    /**
     * Adds one or more houses of a house type to a kavling. Sending the same
     * blok + nomor_kavling again adds more houses to that kavling.
     */
    public function store(Request $request, RumahService $service, string $idTipe)
    {
        $tipe = TipeRumah::find($idTipe);

        if (! $tipe) {
            return $this->error('Tipe rumah tidak ditemukan', 404);
        }

        $validated = $request->validate([
            'blok' => 'nullable|string|max:50',
            'nomor_kavling' => 'required|string|max:50',
            'status' => ['sometimes', Rule::enum(RumahStatus::class)],
            'jumlah_rumah' => 'sometimes|integer|min:1|max:20',
        ]);

        $created = $service->tambah(
            $tipe,
            $validated['blok'] ?? null,
            $validated['nomor_kavling'],
            $validated['status'] ?? RumahStatus::Tersedia,
            (int) ($validated['jumlah_rumah'] ?? 1),
        );

        $first = $created->first()->load(self::RELATIONS);
        $message = $created->count() > 1
            ? "{$created->count()} rumah berhasil ditambahkan pada kavling {$first->kavling->nomor_kavling}"
            : "Rumah {$first->kode_rumah} berhasil ditambahkan";

        return $this->success(
            [
                ...(new RumahResource($first))->resolve($request),
                'jumlah_dibuat' => $created->count(),
                'kode_dibuat' => $created->pluck('kode_rumah')->all(),
            ],
            $message,
            201,
        );
    }

    /**
     * Update the status or buyer (lead) of a house. Setting a house back to
     * "tersedia" releases its buyer. The house code never changes.
     */
    public function update(Request $request, string $id)
    {
        $rumah = Rumah::find($id);

        if (! $rumah) {
            return $this->error('Rumah tidak ditemukan', 404);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::enum(RumahStatus::class)],
            'id_leads' => 'nullable|integer|exists:tb_leads,id',
        ]);

        if ($validated['status'] === RumahStatus::Tersedia->value) {
            $validated['id_leads'] = null;
        }

        $rumah->update($validated);

        return $this->success(new RumahResource($rumah->load(self::RELATIONS)), 'Status rumah berhasil diupdate');
    }
}

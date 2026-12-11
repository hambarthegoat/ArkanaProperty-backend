<?php

namespace App\Http\Controllers\Api\Marketing;

use App\Enums\LeadPriority;
use App\Enums\LeadProgress;
use App\Enums\LeadStatus;
use App\Enums\TimelineStep;
use App\Exceptions\LeadValidationException;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeadsResource;
use App\Models\Leads;
use App\Services\LeadProgressService;
use App\Services\LeadTimelineService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LeadsController extends Controller
{
    use ApiResponse;

    private const RELATIONS = ['perumahan', 'tipeRumah', 'akunLeads', 'rumah.kavling.blok', 'timeline'];

    /**
     * Leads the admin assigned to this marketing, including pending ones
     * that still wait for a transfer receipt. ?status_progres filters by the
     * sales outcome (progres / closing / batal).
     */
    public function index(Request $request)
    {
        $request->validate([
            'status_progres' => ['nullable', Rule::enum(LeadProgress::class)],
        ]);

        $leads = Leads::with(self::RELATIONS)
            ->where('id_marketing', $request->user()->id)
            ->when($request->filled('status_progres'), fn ($q) => $q->where('status_progres', $request->status_progres))
            ->latest('updated_at')
            ->get();

        return $this->success(LeadsResource::collection($leads), 'Assigned leads retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        $leads = $this->findOwned($request, $id, [...self::RELATIONS, 'reports']);

        if (! $leads) {
            return $this->error('Lead not found', 404);
        }

        return $this->success(new LeadsResource($leads), 'Lead detail retrieved successfully');
    }

    /**
     * Marketing keeps its own follow-up state on an assigned lead.
     */
    public function update(Request $request, string $id)
    {
        $leads = $this->findOwned($request, $id);

        if (! $leads) {
            return $this->error('Lead not found', 404);
        }

        $validated = $request->validate([
            'prioritas' => ['sometimes', 'nullable', Rule::enum(LeadPriority::class)],
            'catatan' => 'sometimes|nullable|string|max:2000',
        ]);

        $leads->update($validated);

        return $this->success(new LeadsResource($leads->load(self::RELATIONS)), 'Lead updated successfully');
    }

    /**
     * Sales outcome: progres, closing or batal (with the reason). Cancelling
     * releases houses the lead had booked.
     */
    public function updateStatus(Request $request, string $id, LeadProgressService $service)
    {
        $leads = $this->findOwned($request, $id);

        if (! $leads) {
            return $this->error('Lead not found', 404);
        }

        $validated = $request->validate([
            'status_progres' => ['required', Rule::enum(LeadProgress::class)],
            'keterangan_status' => 'required_if:status_progres,batal|nullable|string|max:2000',
        ], [
            'keterangan_status.required_if' => 'Alasan pembatalan wajib diisi.',
        ]);

        try {
            $result = $service->update($leads, LeadProgress::from($validated['status_progres']), $validated['keterangan_status'] ?? null);
        } catch (LeadValidationException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success([
            'lead' => new LeadsResource($result['lead']->load(self::RELATIONS)),
            'rumah_dilepas' => $result['rumah_dilepas'],
        ], 'Lead status updated successfully');
    }

    /**
     * Marks consumer portal timeline steps done or not done.
     */
    public function updateTimeline(Request $request, string $id, LeadTimelineService $service)
    {
        $leads = $this->findOwned($request, $id);

        if (! $leads) {
            return $this->error('Lead not found', 404);
        }

        if ($leads->status_keseriusan !== LeadStatus::Validated) {
            return $this->error('Timeline hanya bisa diperbarui untuk lead yang sudah tervalidasi.', 422);
        }

        $validated = $request->validate([
            'tahapan' => 'required|array|min:1',
            'tahapan.*.tahap' => ['required', 'distinct', Rule::enum(TimelineStep::class)],
            'tahapan.*.selesai' => 'required|boolean',
            'tahapan.*.tanggal' => 'nullable|date',
            'tahapan.*.catatan' => 'nullable|string|max:1000',
        ]);

        $service->update($leads, $request->user(), $validated['tahapan']);

        return $this->success(new LeadsResource($leads->load(self::RELATIONS)), 'Timeline updated successfully');
    }

    /**
     * The transfer receipt (tanda jadi / booking fee) is collected by the
     * assigned marketing. Admins validate the lead once it is in.
     */
    public function uploadBuktiTransfer(Request $request, string $id)
    {
        $leads = $this->findOwned($request, $id);

        if (! $leads) {
            return $this->error('Lead not found', 404);
        }

        if ($leads->status_keseriusan === LeadStatus::Rejected) {
            return $this->error('Lead sudah ditolak, bukti transfer tidak dapat diunggah.', 422);
        }

        $request->validate([
            'file_bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $old = $leads->file_bukti_transfer;
        $leads->update(['file_bukti_transfer' => $request->file('file_bukti_transfer')->store('bukti-transfer', 'local')]);

        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return $this->success(new LeadsResource($leads->load(self::RELATIONS)), 'Bukti transfer uploaded successfully');
    }

    private function findOwned(Request $request, string $id, array $with = []): ?Leads
    {
        return Leads::with($with)->where('id_marketing', $request->user()->id)->find($id);
    }
}

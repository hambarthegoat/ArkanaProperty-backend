<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\LeadProgress;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Exceptions\LeadValidationException;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeadsResource;
use App\Models\Akun;
use App\Models\Leads;
use App\Models\TipeRumah;
use App\Services\LeadValidationService;
use App\Support\Phone;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeadsController extends Controller
{
    use ApiResponse;

    private const RELATIONS = ['perumahan', 'tipeRumah', 'marketing', 'akunLeads', 'rumah.kavling.blok'];

    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(LeadStatus::class)],
            'status_progres' => ['nullable', Rule::enum(LeadProgress::class)],
            'sumber' => ['nullable', Rule::enum(LeadSource::class)],
            'id_marketing' => 'nullable|integer',
            'search' => 'nullable|string|max:100',
        ]);

        $leads = Leads::with(self::RELATIONS)
            ->when($request->filled('status'), fn ($q) => $q->where('status_keseriusan', $request->status))
            ->when($request->filled('status_progres'), fn ($q) => $q->where('status_progres', $request->status_progres))
            ->when($request->filled('sumber'), fn ($q) => $q->where('sumber', $request->sumber))
            ->when($request->filled('id_marketing'), fn ($q) => $q->where('id_marketing', $request->id_marketing))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($q) use ($request) {
                    $q->whereLike('nama_calon', '%'.$request->search.'%')
                        ->orWhereLike('no_telp', '%'.$request->search.'%');
                });
            })
            ->latest()
            ->get();

        return $this->success(LeadsResource::collection($leads), 'Leads retrieved successfully');
    }

    /**
     * Lead typed in by the admin (walk-in, phone call, referral). The admin
     * picks the house type the buyer wants; the project follows from it.
     * A marketing can be assigned right away.
     */
    public function store(Request $request, LeadValidationService $service)
    {
        $validated = $request->validate([
            'id_tipe' => 'required|integer|exists:tb_tipe_rumah,id',
            'nama_calon' => 'required|string|max:255',
            'no_telp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'pesan' => 'nullable|string|max:2000',
            'id_marketing' => 'nullable|integer|exists:tb_akun,id',
        ]);

        $marketing = isset($validated['id_marketing']) ? Akun::find($validated['id_marketing']) : null;

        if ($marketing && ! $marketing->isMarketing()) {
            throw ValidationException::withMessages(['id_marketing' => 'Akun yang dipilih bukan akun marketing.']);
        }

        $tipe = TipeRumah::findOrFail($validated['id_tipe']);

        $leads = DB::transaction(function () use ($validated, $tipe, $marketing, $service) {
            $leads = Leads::create([
                'id_perumahan' => $tipe->id_perumahan,
                'id_tipe' => $tipe->id,
                'nama_calon' => $validated['nama_calon'],
                'no_telp' => Phone::normalize($validated['no_telp']),
                'pesan' => $validated['pesan'] ?? null,
                'sumber' => LeadSource::Admin,
                'status_keseriusan' => LeadStatus::Pending,
            ]);

            return $marketing ? $service->assign($leads, $marketing) : $leads;
        });

        return $this->success(new LeadsResource($leads->load(self::RELATIONS)), 'Lead created successfully', 201);
    }

    public function show(string $id)
    {
        $leads = Leads::with([...self::RELATIONS, 'reports.marketing'])->find($id);

        if (! $leads) {
            return $this->error('Lead not found', 404);
        }

        return $this->success(new LeadsResource($leads), 'Lead detail retrieved successfully');
    }

    /**
     * is_valid=true validates the transfer receipt (uploaded by marketing), creates (or
     * reuses) the leads portal account and assigns marketing, defaulting to
     * the marketing that uploaded the receipt; is_valid=false rejects the lead.
     */
    public function validateLead(Request $request, string $id, LeadValidationService $service)
    {
        $leads = Leads::find($id);

        if (! $leads) {
            return $this->error('Lead not found', 404);
        }

        $request->validate([
            'is_valid' => 'required|boolean',
            'id_marketing' => 'nullable|integer|exists:tb_akun,id',
        ]);

        $marketingId = $request->input('id_marketing') ?? $leads->id_marketing;

        if ($request->boolean('is_valid') && $marketingId === null) {
            throw ValidationException::withMessages(['id_marketing' => 'Marketing wajib dipilih.']);
        }

        try {
            if (! $request->boolean('is_valid')) {
                $service->reject($leads);

                return $this->success(new LeadsResource($leads->load(self::RELATIONS)), 'Lead has been marked as rejected');
            }

            $result = $service->validate($leads, Akun::findOrFail($marketingId));
        } catch (LeadValidationException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success([
            'lead' => new LeadsResource($result['lead']->load(self::RELATIONS)),
            'kredensial' => $result['kredensial'],
        ], 'Transfer receipt validated, leads account ready and marketing assigned successfully');
    }

    /**
     * Hand a pending lead to a marketing account. Marketing then uploads the
     * transfer receipt and the admin validates.
     */
    public function assign(Request $request, string $id, LeadValidationService $service)
    {
        $leads = Leads::find($id);

        if (! $leads) {
            return $this->error('Lead not found', 404);
        }

        $request->validate([
            'id_marketing' => 'required|integer|exists:tb_akun,id',
        ]);

        try {
            $service->assign($leads, Akun::findOrFail($request->id_marketing));
        } catch (LeadValidationException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(new LeadsResource($leads->load(self::RELATIONS)), 'Lead assigned to marketing successfully');
    }

    public function downloadBuktiTransfer(string $id)
    {
        $leads = Leads::find($id);

        if (! $leads || ! $leads->hasBuktiTransfer() || ! Storage::disk('local')->exists($leads->file_bukti_transfer)) {
            return $this->error('Bukti transfer not found', 404);
        }

        return Storage::disk('local')->response($leads->file_bukti_transfer);
    }
}

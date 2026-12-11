<?php

namespace App\Http\Controllers\Api\Leads;

use App\Http\Controllers\Controller;
use App\Http\Resources\AkunResource;
use App\Http\Resources\LeadsResource;
use App\Models\Leads;
use App\Services\LeadTimelineService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ApiResponse;

    /**
     * Consumer portal summary: the account, its latest lead (project, unit,
     * marketing, sales status) and the purchase timeline, whose steps the
     * marketing marks done (falling back to what the lead's data says).
     */
    public function show(Request $request, LeadTimelineService $timeline)
    {
        $lead = Leads::with(['perumahan', 'tipeRumah', 'marketing', 'rumah.tipeRumah', 'rumah.kavling.blok', 'timeline'])
            ->where('id_akun_leads', $request->user()->id)
            ->latest()
            ->first();

        return $this->success([
            'akun' => new AkunResource($request->user()),
            'lead' => $lead ? new LeadsResource($lead) : null,
            'timeline' => $lead ? $timeline->steps($lead) : [],
        ], 'Profile retrieved successfully');
    }
}

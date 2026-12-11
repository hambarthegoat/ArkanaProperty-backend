<?php

namespace App\Http\Controllers\Api\Management;

use App\Http\Controllers\Controller;
use App\Http\Resources\KalenderResource;
use App\Models\Kalender;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

/**
 * Agenda of every marketing, read-only. ?from/?to (dates) and ?id_marketing
 * narrow it down.
 */
class CalendarController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'id_marketing' => 'nullable|integer',
        ]);

        $agenda = Kalender::with(['marketing', 'leadsAkun'])
            ->when($request->filled('id_marketing'), fn ($q) => $q->where('id_marketing', $request->id_marketing))
            ->when($request->filled('from'), fn ($q) => $q->where('tanggal_kegiatan', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn ($q) => $q->where('tanggal_kegiatan', '<=', $request->date('to')->endOfDay()))
            ->orderBy('tanggal_kegiatan')
            ->get();

        return $this->success(KalenderResource::collection($agenda), 'Agenda retrieved successfully');
    }
}

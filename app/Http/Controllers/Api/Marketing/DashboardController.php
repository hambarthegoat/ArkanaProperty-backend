<?php

namespace App\Http\Controllers\Api\Marketing;

use App\Enums\LeadProgress;
use App\Http\Controllers\Controller;
use App\Http\Resources\KalenderResource;
use App\Http\Resources\LeadsResource;
use App\Models\Kalender;
use App\Models\Leads;
use App\Models\ReportMarketing;
use App\Services\MarketingPerformanceService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    use ApiResponse;

    /**
     * Performance of the logged-in marketing: lead and closing figures for
     * the period (?from, ?to on the date the lead came in), the monthly track
     * record, the leads list (?status_progres), and every agenda on ?tanggal
     * (default today) plus the upcoming 14 days.
     */
    public function index(Request $request, MarketingPerformanceService $performance)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'status_progres' => ['nullable', Rule::enum(LeadProgress::class)],
            'tanggal' => 'nullable|date',
        ]);

        $marketing = $request->user();
        $from = $request->filled('from') ? $request->date('from') : null;
        $to = $request->filled('to') ? $request->date('to') : null;
        $day = $request->filled('tanggal') ? $request->date('tanggal') : now();

        $periodLeads = $performance->leadsQuery($marketing, $from, $to)
            ->with(['perumahan', 'tipeRumah', 'akunLeads', 'rumah.kavling.blok'])
            ->latest()
            ->get();

        $allLeads = Leads::where('id_marketing', $marketing->id)->get(['id', 'created_at', 'status_progres', 'tanggal_status']);

        $agenda = Kalender::with('leadsAkun')->where('id_marketing', $marketing->id);

        return $this->success([
            'periode' => ['from' => $from?->toDateString(), 'to' => $to?->toDateString()],
            'ringkasan' => $performance->summary($periodLeads),
            'track_record' => $performance->trackRecord($allLeads, $to),
            'laporan' => ReportMarketing::where('id_marketing', $marketing->id)
                ->when($from, fn ($q) => $q->whereDate('tanggal_report', '>=', $from->toDateString()))
                ->when($to, fn ($q) => $q->whereDate('tanggal_report', '<=', $to->toDateString()))
                ->count(),
            'leads' => LeadsResource::collection(
                $request->filled('status_progres')
                    ? $periodLeads->where('status_progres', LeadProgress::from($request->status_progres))->values()
                    : $periodLeads
            ),
            'agenda' => [
                'tanggal' => $day->toDateString(),
                'hari_ini' => KalenderResource::collection(
                    (clone $agenda)->whereBetween('tanggal_kegiatan', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
                        ->orderBy('tanggal_kegiatan')->get()
                ),
                'mendatang' => KalenderResource::collection(
                    (clone $agenda)->whereBetween('tanggal_kegiatan', [$day->copy()->addDay()->startOfDay(), $day->copy()->addDays(14)->endOfDay()])
                        ->orderBy('tanggal_kegiatan')->get()
                ),
            ],
        ], 'Marketing dashboard retrieved successfully');
    }
}

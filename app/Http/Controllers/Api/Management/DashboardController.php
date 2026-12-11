<?php

namespace App\Http\Controllers\Api\Management;

use App\Http\Controllers\Controller;
use App\Http\Resources\KalenderResource;
use App\Http\Resources\ReportMarketingResource;
use App\Models\Akun;
use App\Models\Kalender;
use App\Models\Leads;
use App\Models\Perumahan;
use App\Models\ReportMarketing;
use App\Models\Rumah;
use App\Services\MarketingPerformanceService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

/**
 * Read-only overview for management: stock, lead outcomes, performance of
 * every marketing for the period, today's agenda and the latest reports.
 */
class DashboardController extends Controller
{
    use ApiResponse;

    public function index(Request $request, MarketingPerformanceService $performance)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $from = $request->filled('from') ? $request->date('from') : null;
        $to = $request->filled('to') ? $request->date('to') : null;
        $unit = Rumah::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return $this->success([
            'periode' => ['from' => $from?->toDateString(), 'to' => $to?->toDateString()],
            'ringkasan' => $performance->summary($performance->leadsQuery(null, $from, $to)->get()),
            'unit' => [
                'total' => (int) $unit->sum(),
                'tersedia' => (int) ($unit['tersedia'] ?? 0),
                'booking' => (int) ($unit['booking'] ?? 0),
                'terjual' => (int) ($unit['terjual'] ?? 0),
            ],
            'perumahan' => Perumahan::count(),
            'jumlah_marketing' => Akun::where('role', 'marketing')->count(),
            'marketing' => $performance->perMarketing($from, $to),
            'track_record' => $performance->trackRecord(Leads::get(['id', 'created_at', 'status_progres', 'tanggal_status']), $to),
            'agenda_hari_ini' => KalenderResource::collection(
                Kalender::with(['marketing', 'leadsAkun'])
                    ->whereBetween('tanggal_kegiatan', [now()->startOfDay(), now()->endOfDay()])
                    ->orderBy('tanggal_kegiatan')
                    ->get()
            ),
            'report_terbaru' => ReportMarketingResource::collection(
                ReportMarketing::with(['marketing', 'leads'])->latest('tanggal_report')->latest()->limit(5)->get()
            ),
        ], 'Management dashboard retrieved successfully');
    }
}

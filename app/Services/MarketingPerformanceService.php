<?php

namespace App\Services;

use App\Enums\LeadProgress;
use App\Enums\LeadStatus;
use App\Models\Akun;
use App\Models\Kalender;
use App\Models\Leads;
use App\Models\ReportMarketing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Performance figures shared by the marketing dashboard and the management
 * monitoring pages. A period filters leads by the date they came in
 * (created_at); the track record always covers the last months up to the
 * end of the period so the trend stays visible.
 */
class MarketingPerformanceService
{
    /**
     * Leads in the period, optionally for one marketing.
     */
    public function leadsQuery(?Akun $marketing, ?Carbon $from, ?Carbon $to): Builder
    {
        return Leads::query()
            ->when($marketing, fn ($q) => $q->where('id_marketing', $marketing->id))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to->copy()->endOfDay()));
    }

    /**
     * @param  Collection<int, Leads>  $leads
     */
    public function summary(Collection $leads): array
    {
        $total = $leads->count();
        $closing = $leads->where('status_progres', LeadProgress::Closing)->count();

        return [
            'total' => $total,
            'progres' => $leads->where('status_progres', LeadProgress::Progres)->count(),
            'closing' => $closing,
            'batal' => $leads->where('status_progres', LeadProgress::Batal)->count(),
            'pending' => $leads->where('status_keseriusan', LeadStatus::Pending)->count(),
            'validated' => $leads->where('status_keseriusan', LeadStatus::Validated)->count(),
            'rejected' => $leads->where('status_keseriusan', LeadStatus::Rejected)->count(),
            'konversi' => $total > 0 ? round($closing / $total * 100, 1) : 0,
        ];
    }

    /**
     * Leads in, closings and cancellations per month for the last $months
     * months ending at $until. Closings and cancellations count in the month
     * their status was set.
     *
     * @param  Collection<int, Leads>  $leads  every lead in scope, not period-filtered
     */
    public function trackRecord(Collection $leads, ?Carbon $until = null, int $months = 6): array
    {
        $end = ($until ?? now())->copy()->startOfMonth();

        return collect(range($months - 1, 0))->map(function (int $back) use ($leads, $end) {
            $month = $end->copy()->subMonths($back);
            $inMonth = fn ($date) => $date !== null && $date->isSameMonth($month);

            return [
                'bulan' => $month->format('Y-m'),
                'label' => $month->locale('id')->isoFormat('MMM YYYY'),
                'leads' => $leads->filter(fn (Leads $l) => $inMonth($l->created_at))->count(),
                'closing' => $leads->filter(fn (Leads $l) => $l->status_progres === LeadProgress::Closing && $inMonth($l->tanggal_status))->count(),
                'batal' => $leads->filter(fn (Leads $l) => $l->status_progres === LeadProgress::Batal && $inMonth($l->tanggal_status))->count(),
            ];
        })->values()->all();
    }

    /**
     * One row per marketing account with its figures for the period.
     */
    public function perMarketing(?Carbon $from, ?Carbon $to, ?Carbon $day = null): array
    {
        $day ??= now();
        $leads = $this->leadsQuery(null, $from, $to)->whereNotNull('id_marketing')->get()->groupBy('id_marketing');

        $agendaToday = Kalender::query()
            ->whereBetween('tanggal_kegiatan', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->selectRaw('id_marketing, count(*) as total')
            ->groupBy('id_marketing')
            ->pluck('total', 'id_marketing');

        $reports = ReportMarketing::query()
            ->when($from, fn ($q) => $q->whereDate('tanggal_report', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('tanggal_report', '<=', $to->toDateString()))
            ->selectRaw('id_marketing, count(*) as total')
            ->groupBy('id_marketing')
            ->pluck('total', 'id_marketing');

        return Akun::where('role', 'marketing')->orderBy('nama')->get()
            ->map(fn (Akun $akun) => [
                'id' => $akun->id,
                'nama' => $akun->nama ?? $akun->username,
                'username' => $akun->username,
                'no_telp' => $akun->no_telp,
                'ringkasan' => $this->summary($leads->get($akun->id, collect())),
                'agenda_hari_ini' => (int) ($agendaToday[$akun->id] ?? 0),
                'laporan' => (int) ($reports[$akun->id] ?? 0),
            ])
            ->sortByDesc(fn ($row) => [$row['ringkasan']['closing'], $row['ringkasan']['total']])
            ->values()
            ->all();
    }
}

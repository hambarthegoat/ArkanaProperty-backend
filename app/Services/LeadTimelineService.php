<?php

namespace App\Services;

use App\Enums\LeadStatus;
use App\Enums\RumahStatus;
use App\Enums\TimelineStep;
use App\Models\Akun;
use App\Models\Leads;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds the consumer portal timeline of a lead and lets its marketing mark
 * steps done or not done. A step the marketing has set uses that value; a
 * step nobody has set yet falls back to what the lead's data says (validated,
 * marketing assigned, house booked or sold).
 */
class LeadTimelineService
{
    /**
     * @return list<array{key: string, judul: string, deskripsi: string, selesai: bool, status: string, tanggal: ?string, catatan: ?string, diatur_marketing: bool}>
     */
    public function steps(Leads $lead): array
    {
        $saved = $lead->timeline->keyBy(fn ($row) => $row->tahap->value);
        $currentAssigned = false;
        $steps = [];

        foreach (TimelineStep::cases() as $step) {
            $row = $saved->get($step->value);
            $selesai = $row ? $row->selesai : $this->derived($lead, $step);
            $tanggal = $row ? $row->tanggal : ($step === TimelineStep::Pengajuan ? $lead->created_at : null);

            $status = $selesai ? 'completed' : ($currentAssigned ? 'upcoming' : 'current');
            $currentAssigned = $currentAssigned || ! $selesai;

            $steps[] = [
                'key' => $step->value,
                'judul' => $step->label(),
                'deskripsi' => $step->description(),
                'selesai' => $selesai,
                'status' => $status,
                'tanggal' => $selesai && $tanggal ? Carbon::parse($tanggal)->toIso8601String() : null,
                'catatan' => $row?->catatan,
                'diatur_marketing' => $row !== null,
            ];
        }

        return $steps;
    }

    /**
     * Saves the steps the marketing sent. A step marked done without a date
     * gets today's date; a step marked not done loses its date.
     *
     * @param  array<int, array{tahap: string, selesai: bool, tanggal?: ?string, catatan?: ?string}>  $tahapan
     */
    public function update(Leads $lead, Akun $marketing, array $tahapan): Leads
    {
        DB::transaction(function () use ($lead, $marketing, $tahapan) {
            foreach ($tahapan as $item) {
                $selesai = (bool) $item['selesai'];

                $lead->timeline()->updateOrCreate(
                    ['tahap' => $item['tahap']],
                    [
                        'id_marketing' => $marketing->id,
                        'selesai' => $selesai,
                        'tanggal' => $selesai ? (($item['tanggal'] ?? null) ?: now()->toDateString()) : null,
                        'catatan' => $item['catatan'] ?? null,
                    ],
                );
            }
        });

        return $lead->load('timeline');
    }

    private function derived(Leads $lead, TimelineStep $step): bool
    {
        $rumahStatus = $lead->rumah?->status;

        return match ($step) {
            TimelineStep::Pengajuan => true,
            TimelineStep::Validasi => $lead->status_keseriusan === LeadStatus::Validated,
            TimelineStep::Marketing => $lead->id_marketing !== null,
            TimelineStep::Booking => in_array($rumahStatus, [RumahStatus::Booking, RumahStatus::Terjual], true),
            TimelineStep::Terjual => $rumahStatus === RumahStatus::Terjual,
        };
    }
}

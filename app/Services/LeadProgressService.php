<?php

namespace App\Services;

use App\Enums\LeadProgress;
use App\Enums\LeadStatus;
use App\Enums\RumahStatus;
use App\Exceptions\LeadValidationException;
use App\Models\Leads;
use Illuminate\Support\Facades\DB;

/**
 * The assigned marketing records the sales outcome of a lead: still in
 * progress, closing, or cancelled (batal) — also after a booking or DP was
 * already paid.
 */
class LeadProgressService
{
    /**
     * @return array{lead: Leads, rumah_dilepas: list<string>}
     */
    public function update(Leads $lead, LeadProgress $status, ?string $keterangan): array
    {
        if ($lead->status_keseriusan === LeadStatus::Rejected) {
            throw new LeadValidationException('Lead yang sudah ditolak admin tidak bisa diubah statusnya.');
        }

        if ($status === LeadProgress::Closing && $lead->status_keseriusan !== LeadStatus::Validated) {
            throw new LeadValidationException('Lead harus tervalidasi admin sebelum ditandai closing.');
        }

        return DB::transaction(function () use ($lead, $status, $keterangan) {
            $changed = $lead->status_progres !== $status;

            $lead->update([
                'status_progres' => $status,
                'keterangan_status' => $keterangan,
                'tanggal_status' => $changed ? now() : ($lead->tanggal_status ?? now()),
            ]);

            return [
                'lead' => $lead,
                'rumah_dilepas' => $status === LeadProgress::Batal ? $this->releaseBookedHouses($lead) : [],
            ];
        });
    }

    /**
     * A cancelled buyer no longer holds a booked house: it becomes available
     * again (the Rumah model drops the buyer). Sold houses are left to the
     * admin.
     *
     * @return list<string> codes of the released houses
     */
    private function releaseBookedHouses(Leads $lead): array
    {
        $released = [];

        foreach ($lead->rumahDimiliki()->where('status', RumahStatus::Booking)->get() as $rumah) {
            $rumah->update(['status' => RumahStatus::Tersedia]);
            $released[] = $rumah->kode_rumah;
        }

        return $released;
    }
}

<?php

namespace App\Services;

use App\Enums\LeadStatus;
use App\Exceptions\LeadValidationException;
use App\Models\Akun;
use App\Models\Leads;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Shared by the admin API and the Filament panel so both validate leads
 * the same way: transfer receipt (bukti transfer) required, phone number
 * becomes the portal username, and a random password is returned once for
 * the admin to hand over.
 */
class LeadValidationService
{
    /**
     * @return array{lead: Leads, kredensial: array{username: string, password: ?string, akun_baru: bool}}
     */
    public function validate(Leads $lead, Akun $marketing): array
    {
        if ($lead->status_keseriusan === LeadStatus::Validated) {
            throw new LeadValidationException('Lead ini sudah divalidasi.');
        }

        if (! $lead->hasBuktiTransfer()) {
            throw new LeadValidationException('Bukti transfer belum diunggah. Lengkapi bukti transfer sebelum memvalidasi lead.');
        }

        if (! $marketing->isMarketing()) {
            throw new LeadValidationException('Akun yang dipilih bukan akun marketing.');
        }

        $username = Phone::normalize($lead->no_telp);
        $existing = Akun::where('username', $username)->first();

        if ($existing && ! $existing->isLeads()) {
            throw new LeadValidationException('Nomor HP ini sudah dipakai oleh akun '.$existing->role.'.');
        }

        return DB::transaction(function () use ($lead, $marketing, $username, $existing) {
            $password = null;
            $akun = $existing;

            if (! $akun) {
                $password = Str::password(8, symbols: false);
                $akun = Akun::create([
                    'username' => $username,
                    'password' => $password,
                    'role' => 'leads',
                    'nama' => $lead->nama_calon,
                    'no_telp' => $username,
                ]);
            }

            $lead->update([
                'id_akun_leads' => $akun->id,
                'id_marketing' => $marketing->id,
                'status_keseriusan' => LeadStatus::Validated,
                'prioritas' => $lead->prioritas ?? 'sedang',
            ]);

            return [
                'lead' => $lead->load(['perumahan', 'tipeRumah', 'marketing', 'akunLeads']),
                'kredensial' => [
                    'username' => $akun->username,
                    'password' => $password,
                    'akun_baru' => $password !== null,
                ],
            ];
        });
    }

    /**
     * Assign (or reassign) a pending lead to a marketing account so that
     * marketing can collect the transfer receipt before the admin validates it.
     */
    public function assign(Leads $lead, Akun $marketing): Leads
    {
        if ($lead->status_keseriusan === LeadStatus::Validated) {
            throw new LeadValidationException('Lead yang sudah divalidasi tidak bisa ditugaskan ulang.');
        }

        if ($lead->status_keseriusan === LeadStatus::Rejected) {
            throw new LeadValidationException('Lead yang sudah ditolak tidak bisa ditugaskan.');
        }

        if (! $marketing->isMarketing()) {
            throw new LeadValidationException('Akun yang dipilih bukan akun marketing.');
        }

        $lead->update(['id_marketing' => $marketing->id]);

        return $lead;
    }

    public function reject(Leads $lead): Leads
    {
        if ($lead->status_keseriusan === LeadStatus::Validated) {
            throw new LeadValidationException('Lead yang sudah divalidasi tidak bisa ditolak.');
        }

        $lead->update(['status_keseriusan' => LeadStatus::Rejected]);

        return $lead;
    }
}

<?php

namespace App\Enums;

/**
 * Ordered steps of the consumer portal timeline. The case order is the
 * order shown on the portal.
 */
enum TimelineStep: string
{
    case Pengajuan = 'pengajuan';
    case Validasi = 'validasi';
    case Marketing = 'marketing';
    case Booking = 'booking';
    case Terjual = 'terjual';

    public function label(): string
    {
        return match ($this) {
            self::Pengajuan => 'Form Minat Dikirim',
            self::Validasi => 'Verifikasi Bukti Transfer',
            self::Marketing => 'Pendampingan Marketing',
            self::Booking => 'Booking Unit',
            self::Terjual => 'Akad & Serah Terima',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Pengajuan => 'Data minat dan kontak Anda sudah kami terima.',
            self::Validasi => 'Tim admin memverifikasi bukti transfer tanda jadi Anda.',
            self::Marketing => 'Marketing mendampingi survey lokasi dan konsultasi.',
            self::Booking => 'Pembayaran booking/DP dan pemilihan unit rumah.',
            self::Terjual => 'Akad kredit/pelunasan dan serah terima kunci.',
        };
    }
}

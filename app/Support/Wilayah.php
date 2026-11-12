<?php

namespace App\Support;

use App\Models\Recipient;
use App\Models\Rt;
use App\Models\User;

/**
 * Batas wilayah kerja akun kecamatan (role 5) dan kelurahan (role 6),
 * diturunkan dari RT tempat akun itu terdaftar (users.rt_id).
 */
final class Wilayah
{
    public static function kelurahanId(User $user): ?int
    {
        return optional($user->Rts)->kelurahan_id;
    }

    public static function kecamatanId(User $user): ?int
    {
        return optional(optional($user->Rts)->Kelurahan)->kecamatan_id;
    }

    /**
     * Apakah RT berada di wilayah kerja user. Hanya bermakna untuk role 5 dan 6;
     * peran lain selalu false (otorisasinya tidak berbasis wilayah).
     */
    public static function rtDalamWilayah(User $user, $rtId): bool
    {
        $rt = $rtId ? Rt::with('Kelurahan')->find($rtId) : null;

        if (! $rt || ! $rt->Kelurahan) {
            return false;
        }

        if ((int) $user->role_id === Peran::KELURAHAN) {
            return self::kelurahanId($user) !== null && (int) $rt->kelurahan_id === self::kelurahanId($user);
        }

        if ((int) $user->role_id === Peran::KECAMATAN) {
            return self::kecamatanId($user) !== null && (int) $rt->Kelurahan->kecamatan_id === self::kecamatanId($user);
        }

        return false;
    }

    public static function mencakup(User $user, ?Recipient $recipient): bool
    {
        return $recipient !== null && self::rtDalamWilayah($user, $recipient->rt);
    }
}

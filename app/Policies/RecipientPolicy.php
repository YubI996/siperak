<?php

namespace App\Policies;

use App\Models\Recipient;
use App\Models\User;
use App\Support\Peran;
use App\Support\Wilayah;

/**
 * Siapa boleh apa terhadap data penerima.
 *
 * Kecamatan (5) dan kelurahan (6) hanya untuk penerima di wilayahnya;
 * juru antar (8) tidak membuka data penerima (dia memakai halaman pindai QR).
 */
class RecipientPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array((int) $user->role_id, [
            Peran::SUPER_ADMIN, Peran::WALIKOTA, Peran::ADMIN_DINSOS, Peran::ADMIN_DINKES,
            Peran::KECAMATAN, Peran::KELURAHAN, Peran::POKMAS,
        ], true);
    }

    public function view(User $user, Recipient $recipient): bool
    {
        if (in_array((int) $user->role_id, Peran::LINTAS_WILAYAH, true)) {
            return true;
        }

        return in_array((int) $user->role_id, [Peran::KECAMATAN, Peran::KELURAHAN], true)
            && Wilayah::mencakup($user, $recipient);
    }

    /** @param  int|string|null  $rtId  RT penerima baru */
    public function create(User $user, $rtId = null): bool
    {
        $role = (int) $user->role_id;

        if (in_array($role, [Peran::SUPER_ADMIN, Peran::ADMIN_DINSOS], true)) {
            return true;
        }

        return $role === Peran::KELURAHAN && Wilayah::rtDalamWilayah($user, $rtId);
    }

    /** @param  int|string|null  $rtBaru  RT tujuan bila RT penerima ikut diubah */
    public function update(User $user, Recipient $recipient, $rtBaru = null): bool
    {
        $role = (int) $user->role_id;

        if (in_array($role, [Peran::SUPER_ADMIN, Peran::ADMIN_DINSOS], true)) {
            return true;
        }

        return $role === Peran::KELURAHAN
            && Wilayah::mencakup($user, $recipient)
            && ($rtBaru === null || $rtBaru === '' || Wilayah::rtDalamWilayah($user, $rtBaru));
    }

    public function delete(User $user, Recipient $recipient): bool
    {
        return $this->update($user, $recipient);
    }

    /** Toggle status_verif (Belum Diverifikasi / Diverifikasi). */
    public function verifikasi(User $user, Recipient $recipient): bool
    {
        $role = (int) $user->role_id;

        return $role === Peran::SUPER_ADMIN
            || ($role === Peran::KECAMATAN && Wilayah::mencakup($user, $recipient));
    }

    /** Mengajukan / memutuskan status penerimaan (RecipientController@upStat). */
    public function ubahStatus(User $user, Recipient $recipient): bool
    {
        $role = (int) $user->role_id;

        return in_array($role, [Peran::SUPER_ADMIN, Peran::ADMIN_DINSOS], true)
            || ($role === Peran::KELURAHAN && Wilayah::mencakup($user, $recipient));
    }
}

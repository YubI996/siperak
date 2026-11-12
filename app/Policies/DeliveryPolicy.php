<?php

namespace App\Policies;

use App\Models\Delivery;
use App\Models\Menu;
use App\Models\Recipient;
use App\Models\User;
use App\Support\Peran;
use App\Support\Wilayah;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data pengantaran: admin melihat semua; kecamatan/kelurahan sebatas wilayah
 * penerima; pokmas sebatas menu pokmasnya; juru antar sebatas tugasnya.
 */
class DeliveryPolicy
{
    private const SEMUA = [Peran::SUPER_ADMIN, Peran::WALIKOTA, Peran::ADMIN_DINSOS, Peran::ADMIN_DINKES];

    public function viewAny(User $user): bool
    {
        return $user->role_id !== null;
    }

    public function view(User $user, Delivery $delivery): bool
    {
        $role = (int) $user->role_id;

        if (in_array($role, self::SEMUA, true)) {
            return true;
        }

        return match ($role) {
            Peran::KECAMATAN, Peran::KELURAHAN => Wilayah::mencakup($user, $delivery->Penerima),
            Peran::POKMAS => $this->menuMilik($user, $delivery->menu),
            Peran::JURU_ANTAR => $delivery->pengantar === null || (int) $delivery->pengantar === (int) $user->id,
            default => false,
        };
    }

    /**
     * @param  int|string|null  $menuId
     * @param  int|string|null  $penerimaId
     */
    public function create(User $user, $menuId = null, $penerimaId = null): bool
    {
        $role = (int) $user->role_id;

        if (in_array($role, [Peran::SUPER_ADMIN, Peran::ADMIN_DINSOS], true)) {
            return true;
        }

        if ($role === Peran::POKMAS) {
            return $this->menuMilik($user, $menuId);
        }

        if ($role === Peran::KELURAHAN) {
            return Wilayah::mencakup($user, $penerimaId ? Recipient::find($penerimaId) : null);
        }

        return false;
    }

    public function update(User $user, Delivery $delivery): bool
    {
        $role = (int) $user->role_id;

        if (in_array($role, [Peran::SUPER_ADMIN, Peran::ADMIN_DINSOS], true)) {
            return true;
        }

        return in_array($role, [Peran::KELURAHAN, Peran::POKMAS, Peran::JURU_ANTAR], true)
            && $this->view($user, $delivery);
    }

    public function delete(User $user, Delivery $delivery): bool
    {
        return in_array((int) $user->role_id, [Peran::SUPER_ADMIN, Peran::ADMIN_DINSOS], true);
    }

    /** Batasi query daftar pengantaran sesuai aturan view(). */
    public static function batasi(Builder $query, User $user): Builder
    {
        $role = (int) $user->role_id;

        return match (true) {
            in_array($role, self::SEMUA, true) => $query,
            $role === Peran::KELURAHAN => $query->whereHas('Penerima.Rts', fn ($q) => $q->where('kelurahan_id', Wilayah::kelurahanId($user))),
            $role === Peran::KECAMATAN => $query->whereHas('Penerima.Rts.Kelurahan', fn ($q) => $q->where('kecamatan_id', Wilayah::kecamatanId($user))),
            $role === Peran::POKMAS => $query->whereHas('Menus.Pokmas', fn ($q) => $q->where('ketua', $user->id)),
            $role === Peran::JURU_ANTAR => $query->where('pengantar', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function menuMilik(User $user, $menuId): bool
    {
        return $menuId !== null
            && Menu::whereKey($menuId)->whereHas('Pokmas', fn ($q) => $q->where('ketua', $user->id))->exists();
    }
}

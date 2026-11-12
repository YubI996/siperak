<?php

namespace App\Policies;

use App\Models\Menu;
use App\Models\Pokmas;
use App\Models\User;
use App\Support\Peran;

/**
 * Menu dikelola admin (1, 3) dan ketua pokmas (7) untuk pokmasnya sendiri.
 */
class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return (int) $user->role_id !== Peran::JURU_ANTAR;
    }

    public function view(User $user, Menu $menu): bool
    {
        return $this->viewAny($user);
    }

    /** @param  int|string|null  $pokmasId  pokmas pemilik menu baru */
    public function create(User $user, $pokmasId = null): bool
    {
        return $this->isAdmin($user)
            || ((int) $user->role_id === Peran::POKMAS && $this->ketuaDari($user, $pokmasId));
    }

    public function update(User $user, Menu $menu): bool
    {
        return $this->isAdmin($user)
            || ((int) $user->role_id === Peran::POKMAS && $this->ketuaDari($user, $menu->pokmas));
    }

    public function delete(User $user, Menu $menu): bool
    {
        return $this->update($user, $menu);
    }

    private function isAdmin(User $user): bool
    {
        return in_array((int) $user->role_id, [Peran::SUPER_ADMIN, Peran::ADMIN_DINSOS], true);
    }

    private function ketuaDari(User $user, $pokmasId): bool
    {
        return $pokmasId !== null
            && Pokmas::whereKey($pokmasId)->where('ketua', $user->id)->exists();
    }
}

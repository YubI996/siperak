<?php

namespace App\Support;

/**
 * Nilai users.role_id (lihat RoleSeeder).
 */
final class Peran
{
    public const SUPER_ADMIN = 1;
    public const WALIKOTA = 2;
    public const ADMIN_DINSOS = 3;   // admin1
    public const ADMIN_DINKES = 4;   // admin2
    public const KECAMATAN = 5;
    public const KELURAHAN = 6;
    public const POKMAS = 7;
    public const JURU_ANTAR = 8;

    /** Peran yang melihat semua penerima tanpa batas wilayah. */
    public const LINTAS_WILAYAH = [self::SUPER_ADMIN, self::WALIKOTA, self::ADMIN_DINSOS, self::ADMIN_DINKES, self::POKMAS];
}

<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'role_id' => function () {
                // Peran dan RT wajib ada (FK); di DB uji yang kosong buat seperlunya.
                DB::table('roles')->insertOrIgnore(['id' => 3, 'nama' => 'admin1']);

                return 3;
            },
            'rt_id' => function () {
                if ($id = DB::table('rts')->value('id')) {
                    return $id;
                }
                $kec = DB::table('kecamatans')->insertGetId(['nama_kec' => 'Uji']);
                $kel = DB::table('kelurahans')->insertGetId(['nama_kel' => 'Uji', 'kecamatan_id' => $kec]);

                return DB::table('rts')->insertGetId(['nama_rt' => '001', 'kelurahan_id' => $kel]);
            },
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'email_verified_at' => now(),
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     *
     * @return static
     */
    public function unverified()
    {
        return $this->state(function (array $attributes) {
            return [
                'email_verified_at' => null,
            ];
        });
    }
}

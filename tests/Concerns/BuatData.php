<?php

namespace Tests\Concerns;

use App\Models\Delivery;
use App\Models\Menu;
use App\Models\Pokmas;
use App\Models\Recipient;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Data uji minimal: dua kecamatan (A, B), masing-masing satu kelurahan dan satu RT.
 * Semua data pribadi dari Faker.
 */
trait BuatData
{
    protected int $rtA;
    protected int $rtB;

    protected function siapkanWilayah(): void
    {
        $this->seed(RoleSeeder::class);

        foreach (['A', 'B'] as $kode) {
            $kec = DB::table('kecamatans')->insertGetId(['nama_kec' => "Kec $kode"]);
            $kel = DB::table('kelurahans')->insertGetId(['nama_kel' => "Kel $kode", 'kecamatan_id' => $kec]);
            $this->{"rt$kode"} = DB::table('rts')->insertGetId(['nama_rt' => "RT $kode", 'kelurahan_id' => $kel]);
        }
    }

    protected function userRole(int $roleId, ?int $rtId = null): User
    {
        return User::factory()->create(['role_id' => $roleId, 'rt_id' => $rtId ?? $this->rtA]);
    }

    protected function penerima(?int $rtId = null, array $attrs = []): Recipient
    {
        $r = Recipient::factory()->make(array_merge(['rt' => $rtId ?? $this->rtA], $attrs));
        $r->slug = random_slug();
        $r->status_verif = $attrs['status_verif'] ?? 'Diverifikasi';
        $r->save();

        return $r;
    }

    protected function menuUntuk(User $ketua): Menu
    {
        $pokmas = Pokmas::create(['nama' => 'Pokmas uji', 'alamat' => 'Jl. Uji', 'rt_id' => $ketua->rt_id, 'ketua' => $ketua->id]);

        return Menu::create(['pokmas' => $pokmas->id, 'karbo' => 'Nasi', 'waktu' => 'Siang', 'foto' => 'default.png']);
    }

    protected function pengantaran(Recipient $r, Menu $m, ?User $pengantar = null): Delivery
    {
        return Delivery::create(['penerima' => $r->id, 'menu' => $m->id, 'pengantar' => optional($pengantar)->id, 'status' => 'Belum diantar']);
    }
}

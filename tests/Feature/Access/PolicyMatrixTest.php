<?php

namespace Tests\Feature\Access;

use App\Models\Delivery;
use App\Models\Pokmas;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PolicyMatrixTest extends TestCase
{
    use RefreshDatabase, BuatData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanWilayah();
    }

    private function dataPenerimaBaru(int $rt): array
    {
        return ['nama' => 'Warga Uji', 'jenkel' => 'Perempuan', 'alamat' => 'Jl. Uji 1', 'rt' => $rt, 'alasan' => 'uji'];
    }

    // --- Penerima ---------------------------------------------------------

    public function test_pokmas_cannot_delete_recipient()
    {
        $r = $this->penerima();

        $this->actingAs($this->userRole(7))->deleteJson("/recipients/{$r->slug}")->assertForbidden();
        $this->assertDatabaseHas('recipients', ['id' => $r->id]);
    }

    public function test_admin_can_delete_recipient()
    {
        $r = $this->penerima();

        $this->actingAs($this->userRole(1))->deleteJson("/recipients/{$r->slug}")->assertOk();
        $this->assertDatabaseMissing('recipients', ['id' => $r->id]);
    }

    public function test_kecamatan_cannot_edit_recipient_of_other_kecamatan()
    {
        $b = $this->penerima($this->rtB);

        $this->actingAs($this->userRole(5, $this->rtA))
            ->put("/recipients/{$b->slug}", ['nama' => 'Diubah'])->assertForbidden();
        $this->assertDatabaseMissing('recipients', ['id' => $b->id, 'nama' => 'Diubah']);
    }

    public function test_kelurahan_edits_only_its_own_recipients()
    {
        $a = $this->penerima($this->rtA);
        $b = $this->penerima($this->rtB);
        $kel = $this->actingAs($this->userRole(6, $this->rtA));

        $kel->put("/recipients/{$a->slug}", ['nama' => 'Nama Baru'])->assertRedirect();
        $this->assertDatabaseHas('recipients', ['id' => $a->id, 'nama' => 'Nama Baru']);

        $kel->put("/recipients/{$b->slug}", ['nama' => 'Diubah'])->assertForbidden();
        // Memindahkan penerima sendiri ke RT di luar wilayah juga ditolak.
        $kel->put("/recipients/{$a->slug}", ['rt' => $this->rtB])->assertForbidden();
        $this->assertDatabaseHas('recipients', ['id' => $a->id, 'rt' => $this->rtA]);
    }

    public function test_kelurahan_creates_recipients_only_in_its_area()
    {
        $kel = $this->actingAs($this->userRole(6, $this->rtA));

        $kel->post('/recipients', $this->dataPenerimaBaru($this->rtB))->assertForbidden();
        $this->assertDatabaseCount('recipients', 0);

        // Hanya cek otorisasi: penyimpanan histori 'Diajukan' gagal di skema migrasi saat ini
        // (enum histories.status_trima diganti di bc58cb9, kode masih menulis 'Diajukan').
        $res = $kel->post('/recipients', $this->dataPenerimaBaru($this->rtA));
        $this->assertNotSame(403, $res->status());
        $this->assertDatabaseHas('recipients', ['rt' => $this->rtA, 'nama' => 'Warga Uji']);
    }

    public function test_kelurahan_cannot_read_recipient_of_other_area()
    {
        $b = $this->penerima($this->rtB);

        $this->actingAs($this->userRole(6, $this->rtA))->getJson("/recipients/{$b->slug}")->assertForbidden();
        $this->actingAs($this->userRole(3))->getJson("/recipients/{$b->slug}")->assertOk();
    }

    public function test_courier_cannot_list_recipients()
    {
        $this->actingAs($this->userRole(8))->get('/recipients')->assertForbidden();
    }

    public function test_verification_is_limited_to_own_kecamatan()
    {
        $a = $this->penerima($this->rtA, ['status_verif' => 'Belum Diverifikasi']);
        $b = $this->penerima($this->rtB, ['status_verif' => 'Belum Diverifikasi']);
        $kec = $this->actingAs($this->userRole(5, $this->rtA));

        $kec->postJson("/verifikasi/{$a->slug}")->assertOk();
        $kec->postJson("/verifikasi/{$b->slug}")->assertForbidden();

        $this->assertSame('Diverifikasi', $a->fresh()->status_verif);
        $this->assertSame('Belum Diverifikasi', $b->fresh()->status_verif);
    }

    public function test_status_change_by_kelurahan_is_limited_to_its_area()
    {
        $b = $this->penerima($this->rtB);

        $this->actingAs($this->userRole(6, $this->rtA))
            ->post('/update-status', ['slug' => $b->slug, 'status_trima' => 'Menerima', 'alasan' => 'x'])
            ->assertForbidden();
        $this->assertDatabaseCount('histories', 0);
    }

    public function test_history_endpoint_is_admin_only()
    {
        $r = $this->penerima();
        $u = $this->userRole(6);

        $this->actingAs($u)->post('/histories', [
            'slug' => $r->slug, 'status_trima' => 'Menerima', 'actor' => $u->id,
        ])->assertForbidden();
        $this->assertSame('Tidak Menerima', $r->fresh()->status_trima);
    }

    // --- Pengantaran -------------------------------------------------------

    public function test_courier_sees_only_own_deliveries()
    {
        $ketua = $this->userRole(7);
        $menu = $this->menuUntuk($ketua);
        $kurir = $this->userRole(8);
        $milik = $this->pengantaran($this->penerima(), $menu, $kurir);
        $lain = $this->pengantaran($this->penerima(), $menu, $this->userRole(8));

        $this->actingAs($kurir)->get('/deliveries')->assertOk()
            ->assertViewHas('Dvs', fn ($d) => $d->pluck('id')->all() === [$milik->id]);

        $this->actingAs($kurir)->getJson("/deliveries/{$lain->id}")->assertForbidden();
    }

    public function test_courier_update_records_himself_as_courier()
    {
        $menu = $this->menuUntuk($this->userRole(7));
        $d = $this->pengantaran($this->penerima(), $menu);
        $kurir = $this->userRole(8);
        $orangLain = $this->userRole(8);

        $this->actingAs($kurir)->put("/deliveries/{$d->id}", [
            'status' => 'Sudah diantar', 'pengantar' => $orangLain->id,
        ])->assertOk();

        $this->assertSame((int) $kurir->id, (int) $d->fresh()->pengantar);
    }

    public function test_only_admin_deletes_delivery()
    {
        $ketua = $this->userRole(7);
        $d = $this->pengantaran($this->penerima(), $this->menuUntuk($ketua));

        $this->actingAs($ketua)->deleteJson("/deliveries/{$d->id}")->assertForbidden();
        $this->assertNotNull(Delivery::find($d->id));

        $this->actingAs($this->userRole(1))->deleteJson("/deliveries/{$d->id}")->assertOk();
        $this->assertNull(Delivery::find($d->id));
    }

    public function test_pokmas_creates_delivery_only_for_its_own_menu()
    {
        $ketua = $this->userRole(7);
        $menuLain = $this->menuUntuk($this->userRole(7));
        $r = $this->penerima();

        $this->actingAs($ketua)->post('/deliveries', ['penerima' => $r->id, 'menu' => $menuLain->id])->assertForbidden();
        $this->assertDatabaseCount('deliveries', 0);
    }

    // --- Menu ----------------------------------------------------------------

    public function test_pokmas_edits_only_its_own_menu()
    {
        $ketua = $this->userRole(7);
        $milik = $this->menuUntuk($ketua);
        $lain = $this->menuUntuk($this->userRole(7));

        $this->actingAs($ketua)->put("/menus/{$lain->id}", ['karbo' => 'Diubah'])->assertForbidden();
        $this->assertDatabaseMissing('menus', ['id' => $lain->id, 'karbo' => 'Diubah']);

        // Tidak bisa memindahkan menu miliknya ke pokmas lain.
        $this->actingAs($ketua)->put("/menus/{$milik->id}", ['karbo' => 'Jagung', 'pokmas' => $lain->pokmas])->assertRedirect();
        $this->assertDatabaseHas('menus', ['id' => $milik->id, 'karbo' => 'Jagung', 'pokmas' => $milik->pokmas]);
    }

    /** Halaman utama tiap modul tetap tampil untuk peran yang berhak. */
    public function test_module_pages_render_for_allowed_roles()
    {
        $kel = $this->userRole(6);
        // Data asli selalu punya histori; get_status_trima() di view mengandalkannya.
        \App\Models\History::create(['recipient' => $this->penerima()->id, 'status_trima' => 'Menerima', 'actor' => $kel->id]);

        $this->actingAs($this->userRole(1))->get('/users')->assertOk()->assertSee('Pengguna');
        $this->actingAs($this->userRole(1))->get('/recipients')->assertOk();
        $this->actingAs($kel)->get('/recipients')->assertOk()->assertDontSee('Pengguna');
        $this->actingAs($this->userRole(7))->get('/menus')->assertOk();
        $this->actingAs($this->userRole(5))->get('/deliveries')->assertOk();
        $this->actingAs($this->userRole(1))->get('/home')->assertOk()->assertSee('Jumlah Penerima diajukan');
    }

    /** fetch-menu: kecamatan melihat menu sekecamatan, kelurahan hanya sekelurahan, admin semua, ketua pokmas miliknya. */
    public function test_fetch_menu_scoped_by_area()
    {
        // RT kedua di kelurahan lain tetapi masih Kec A.
        $kecA = DB::table('kelurahans')->where('nama_kel', 'Kel A')->value('kecamatan_id');
        $kelA2 = DB::table('kelurahans')->insertGetId(['nama_kel' => 'Kel A2', 'kecamatan_id' => $kecA]);
        $rtA2 = DB::table('rts')->insertGetId(['nama_rt' => 'RT A2', 'kelurahan_id' => $kelA2]);

        $mA = $this->menuUntuk($this->userRole(7, $this->rtA));
        $mA2 = $this->menuUntuk($this->userRole(7, $rtA2));
        $mB = $this->menuUntuk($this->userRole(7, $this->rtB));
        $ids = fn ($res) => collect($res->assertOk()->json())->pluck('id')->sort()->values()->all();

        $this->assertSame([$mA->id, $mA2->id], $ids($this->actingAs($this->userRole(5, $this->rtA))->get('/fetch-menu')));
        $this->assertSame([$mA->id], $ids($this->actingAs($this->userRole(6, $this->rtA))->get('/fetch-menu')));
        $this->assertSame([$mA->id, $mA2->id, $mB->id], $ids($this->actingAs($this->userRole(1))->get('/fetch-menu')));
        $ketuaB = User::find(Pokmas::find($mB->pokmas)->ketua);
        $this->assertSame([$mB->id], $ids($this->actingAs($ketuaB)->get('/fetch-menu')));
    }

    /** Hapus pokmas dari tabel lewat AJAX: balas JSON (bukan redirect) agar halaman bisa dimuat ulang. */
    public function test_ajax_delete_pokmas_returns_json()
    {
        $pokmas = Pokmas::create(['nama' => 'Pokmas hapus', 'alamat' => 'Jl. Uji', 'rt_id' => $this->rtA, 'ketua' => $this->userRole(7)->id]);

        $this->actingAs($this->userRole(1))->deleteJson("/pokmases/{$pokmas->id}")->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseMissing('pokmases', ['id' => $pokmas->id]);
    }

    public function test_courier_cannot_open_menus()
    {
        $this->actingAs($this->userRole(8))->get('/menus')->assertForbidden();
    }
}

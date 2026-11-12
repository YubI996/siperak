<?php

namespace Tests\Feature\Security;

use App\Models\Document;
use App\Models\Recipient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use RefreshDatabase, BuatData;

    private const SVG = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanWilayah();
        Storage::fake('public');
    }

    private function dataPenerima(array $extra = []): array
    {
        return array_merge(['nama' => 'Warga Uji', 'jenkel' => 'Laki-laki', 'alamat' => 'Jl. Uji', 'rt' => $this->rtA], $extra);
    }

    public function test_svg_photo_is_rejected()
    {
        $svg = UploadedFile::fake()->createWithContent('foto.svg', self::SVG);

        $this->actingAs($this->userRole(1))
            ->post('/recipients', $this->dataPenerima(['foto_penerima' => $svg]))
            ->assertSessionHasErrors('foto_penerima');

        $this->assertDatabaseCount('recipients', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_svg_disguised_as_jpg_is_rejected()
    {
        // Berkas nyata (bukan fake) supaya MIME ditebak dari isi, seperti unggahan sungguhan.
        $tmp = tempnam(sys_get_temp_dir(), 'svg');
        file_put_contents($tmp, self::SVG);
        $svg = new UploadedFile($tmp, 'foto.jpg', 'image/jpeg', null, true);

        $this->actingAs($this->userRole(1))
            ->post('/recipients', $this->dataPenerima(['foto_ktp' => $svg]))
            ->assertSessionHasErrors('foto_ktp');
    }

    public function test_svg_rejected_for_menu_and_delivery_photos()
    {
        $ketua = $this->userRole(7);
        $menu = $this->menuUntuk($ketua);
        $d = $this->pengantaran($this->penerima(), $menu);

        $this->actingAs($ketua)->put("/menus/{$menu->id}", [
            'foto' => UploadedFile::fake()->createWithContent('m.svg', self::SVG),
        ])->assertSessionHasErrors('foto');

        $this->actingAs($this->userRole(1))->put("/deliveries/{$d->id}", [
            'dok' => UploadedFile::fake()->createWithContent('d.svg', self::SVG),
        ])->assertSessionHasErrors('dok');
    }

    public function test_stored_name_ignores_client_name()
    {
        $foto = UploadedFile::fake()->image('../../evil.php.jpg', 20, 20);

        $this->actingAs($this->userRole(1))
            ->post('/recipients', $this->dataPenerima(['foto_penerima' => $foto]))
            ->assertSessionHasNoErrors();

        $nama = Recipient::firstOrFail()->foto_penerima;
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.jpg$/', $nama);
        Storage::disk('public')->assertExists('foto_penerima/'.$nama);
    }

    public function test_unknown_upload_fields_are_not_stored()
    {
        $this->actingAs($this->userRole(1))->post('/recipients', $this->dataPenerima([
            'foto_lain' => UploadedFile::fake()->image('x.jpg'),
        ]));

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_two_documents_with_same_name_do_not_overwrite()
    {
        $admin = $this->actingAs($this->userRole(1));

        foreach (['001/2026', '002/2026'] as $nomor) {
            $admin->post('/documents', [
                'nama_berkas' => 'Surat Keputusan',
                'nomor_tanggal' => $nomor,
                'file_berkas' => UploadedFile::fake()->create('sk.pdf', 10, 'application/pdf'),
            ])->assertSessionHasNoErrors();
        }

        $paths = Document::pluck('file_berkas')->all();
        $this->assertCount(2, array_unique($paths));
        $this->assertCount(2, Storage::disk('public')->files('documents'));
        foreach ($paths as $p) {
            $this->assertMatchesRegularExpression('#^documents/[0-9a-f-]{36}\.pdf$#', $p);
        }
    }

    public function test_legacy_svg_is_served_as_attachment_with_sandbox()
    {
        Storage::disk('public')->put('foto_penerima/lama.svg', self::SVG);

        $res = $this->actingAs($this->userRole(3))->get('/storage/foto_penerima/lama.svg');

        $res->assertOk();
        $this->assertStringContainsString('attachment', $res->headers->get('Content-Disposition'));
        $this->assertSame('sandbox', $res->headers->get('Content-Security-Policy'));
    }

    public function test_photo_is_still_served_inline()
    {
        Storage::disk('public')->put('foto_penerima/a.png', UploadedFile::fake()->image('a.png')->getContent());

        $res = $this->actingAs($this->userRole(3))->get('/storage/foto_penerima/a.png');

        $res->assertOk();
        $this->assertStringNotContainsString('attachment', (string) $res->headers->get('Content-Disposition'));
        $this->assertSame('sandbox', $res->headers->get('Content-Security-Policy'));
    }
}

<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class PublicRoutesTest extends TestCase
{
    use RefreshDatabase, BuatData;

    /** @dataProvider ruteDevDihapus */
    public function test_dev_routes_are_removed(string $uri)
    {
        $this->get($uri)->assertNotFound();
    }

    public static function ruteDevDihapus(): array
    {
        return [['/table'], ['/map'], ['/form'], ['/calendar'], ['/dash'], ['/form2']];
    }

    /** @dataProvider ruteJson */
    public function test_json_routes_require_login(string $method, string $uri)
    {
        $this->call($method, $uri)->assertRedirect(route('login'));
    }

    public static function ruteJson(): array
    {
        return [
            ['GET', '/api/pokmas'],
            ['GET', '/fetch-penerima'],
            ['GET', '/fetch-menu'],
            ['POST', '/api/fetch-kelurahan'],
            ['POST', '/api/fetch-rt'],
            ['GET', '/scan'],
            ['GET', '/api/documents'],
        ];
    }

    public function test_scanner_is_for_couriers_only()
    {
        $this->siapkanWilayah();

        $this->actingAs($this->userRole(7))->get('/scan')->assertForbidden();
    }

    public function test_documents_are_for_admins_only()
    {
        $this->siapkanWilayah();

        $this->actingAs($this->userRole(6))->get('/api/documents')->assertForbidden();
        \App\Models\Document::create(['nama_berkas' => 'SK', 'nomor_tanggal' => '1/2026', 'file_berkas' => 'documents/x.pdf']);
        $this->actingAs($this->userRole(3))->get('/api/documents')->assertOk();
    }
}

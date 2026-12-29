<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatData;
use Tests\TestCase;

/** Kartu QR penerima dicetak sebagai PDF lewat DomPDF. */
class PdfQrTest extends TestCase
{
    use RefreshDatabase, BuatData;

    public function test_qr_card_renders_as_pdf()
    {
        $this->siapkanWilayah();
        $r = $this->penerima();

        $res = $this->actingAs($this->userRole(1))->get("/recipients/qr/{$r->slug}");

        $res->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }
}

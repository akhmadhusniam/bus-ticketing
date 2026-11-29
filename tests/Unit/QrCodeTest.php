<?php

namespace Tests\Unit;

use App\Support\QrCode;
use PHPUnit\Framework\TestCase;

class QrCodeTest extends TestCase
{
    public function test_kode_pendek_menghasilkan_qr_versi_satu(): void
    {
        $matrix = QrCode::matrix('DEMO2026');

        $this->assertCount(21, $matrix);
        $this->assertCount(21, $matrix[0]);
        $this->assertTrue($matrix[0][0]);
        $this->assertFalse($matrix[0][7]);
    }

    public function test_kode_berbeda_menghasilkan_pola_berbeda(): void
    {
        $this->assertNotSame(QrCode::matrix('DEMO2026'), QrCode::matrix('DEMO2027'));
    }

    public function test_svg_memiliki_label_aksesibel(): void
    {
        $svg = QrCode::svg('DEMO2026');

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('QR kode booking DEMO2026', $svg);
        $this->assertStringContainsString('<rect', $svg);
    }
}

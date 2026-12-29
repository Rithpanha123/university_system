<?php

namespace Tests\Unit;

use App\Services\Tuition\KhqrPayload;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class KhqrPayloadTest extends TestCase
{
    /**
     * Official bakong-khqr SDK documentation sample (README "Generate KHQR for an individual").
     */
    private const OFFICIAL_VECTOR = '00020101021229180014jonhsmith@nbcq52045999530311654035005802KH5910Jonh Smith6010PHNOM PENH993400131742250594187011317422506541846304EA38';

    public function test_crc16_matches_the_official_bakong_khqr_vector(): void
    {
        $this->assertSame('EA38', KhqrPayload::crc16(substr(self::OFFICIAL_VECTOR, 0, -4)));
        $this->assertTrue(KhqrPayload::verify(self::OFFICIAL_VECTOR));

        $tampered = substr(self::OFFICIAL_VECTOR, 0, -1).'0';
        $this->assertFalse(KhqrPayload::verify($tampered));
    }

    public function test_generates_dynamic_usd_khqr_with_md5_and_timestamp(): void
    {
        $generator = new KhqrPayload('school@abaa', 'Bour Kry University', 'Phnom Penh', '8211');

        $result = $generator->generate(12.5, 'USD', 'INV-20261227-0001', 1798346582000, 1798347482000, 'Tuition', 'POS');

        $this->assertStringStartsWith('000201', $result['qr']);
        $this->assertSame(md5($result['qr']), $result['md5']);
        $this->assertTrue(KhqrPayload::verify($result['qr']));
        $this->assertStringContainsString('010212', $result['qr']);                 // dynamic QR
        $this->assertStringContainsString('29150011school@abaa', $result['qr']);    // tag 29 + bakong account id
        $this->assertStringContainsString('52048211', $result['qr']);               // MCC
        $this->assertStringContainsString('5303840', $result['qr']);                // USD
        $this->assertStringContainsString('540512.50', $result['qr']);              // amount
        $this->assertStringContainsString('5802KH', $result['qr']);
        $this->assertStringContainsString('0117INV-20261227-0001', $result['qr']);  // bill number
        $this->assertStringContainsString('0013179834658200001131798347482000', $result['qr']); // tag 99 timestamps
    }

    public function test_generates_khr_amount_as_whole_riel(): void
    {
        $generator = new KhqrPayload('school@abaa', 'School', 'Phnom Penh');

        $result = $generator->generate(51250, 'KHR', 'INV-1', 1798346582000, 1798347482000);

        $this->assertStringContainsString('5303116', $result['qr']);
        $this->assertStringContainsString('540551250', $result['qr']);
        $this->assertTrue(KhqrPayload::verify($result['qr']));
    }

    public function test_rejects_fractional_khr_amount(): void
    {
        $generator = new KhqrPayload('school@abaa', 'School', 'Phnom Penh');

        $this->expectException(InvalidArgumentException::class);
        $generator->generate(10.5, 'KHR', 'INV-1', 1798346582000, 1798347482000);
    }

    public function test_rejects_account_id_without_bank_suffix(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new KhqrPayload('school', 'School', 'Phnom Penh');
    }

    public function test_rejects_expiry_before_creation(): void
    {
        $generator = new KhqrPayload('school@abaa', 'School', 'Phnom Penh');

        $this->expectException(InvalidArgumentException::class);
        $generator->generate(5, 'USD', 'INV-1', 1798347482000, 1798346582000);
    }
}

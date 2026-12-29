<?php

namespace Tests\Unit;

use App\Services\InvoiceDesigner\AmountInWords;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    private AmountInWords $words;

    protected function setUp(): void
    {
        parent::setUp();

        $this->words = new AmountInWords;
    }

    public function test_english_dollars(): void
    {
        $this->assertSame('Two hundred fifty dollars only', $this->words->usd(250));
        $this->assertSame('Two hundred fifty dollars and fifty cents only', $this->words->usd(250.5));
        $this->assertSame('One dollar and one cent only', $this->words->usd(1.01));
        $this->assertSame('Zero dollars only', $this->words->usd(0));
        $this->assertSame(
            'One thousand two hundred thirty-four dollars and fifty-six cents only',
            $this->words->usd(1234.56)
        );
    }

    public function test_khmer_dollars(): void
    {
        $this->assertSame('ពីររយហាសិបដុល្លារប៉ុណ្ណោះ', $this->words->usdKhmer(250));
        $this->assertSame('ដប់ប្រាំដុល្លារប៉ុណ្ណោះ', $this->words->usdKhmer(15));
    }

    public function test_khmer_riel(): void
    {
        $this->assertSame('ប្រាំមួយសែនមួយម៉ឺនប្រាំពាន់រៀលប៉ុណ្ណោះ', $this->words->khr(615000));
        $this->assertSame('សូន្យរៀលប៉ុណ្ណោះ', $this->words->khr(0));
    }

    public function test_khmer_number_reading(): void
    {
        $this->assertSame('មួយ', $this->words->khmerInteger(1));
        $this->assertSame('ដប់', $this->words->khmerInteger(10));
        $this->assertSame('ដប់ប្រាំ', $this->words->khmerInteger(15));
        $this->assertSame('ម្ភៃប្រាំ', $this->words->khmerInteger(25));
        $this->assertSame('មួយរយ', $this->words->khmerInteger(100));
        $this->assertSame('មួយរយប្រាំ', $this->words->khmerInteger(105));
    }
}

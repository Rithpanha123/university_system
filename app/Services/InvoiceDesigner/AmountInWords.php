<?php

namespace App\Services\InvoiceDesigner;

/**
 * "Amount in words" for the {{amount_in_words}} (English) and
 * {{amount_in_words_kh}} (Khmer) placeholders.
 */
class AmountInWords
{
    private const ONES = [
        '', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine',
        'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen',
        'seventeen', 'eighteen', 'nineteen',
    ];

    private const TENS = [
        '', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety',
    ];

    private const SCALES = [
        1_000_000_000 => 'billion',
        1_000_000 => 'million',
        1_000 => 'thousand',
    ];

    private const KH_ONES = [
        '', 'មួយ', 'ពីរ', 'បី', 'បួន', 'ប្រាំ', 'ប្រាំមួយ', 'ប្រាំពីរ', 'ប្រាំបី', 'ប្រាំបួន',
    ];

    private const KH_TENS = [
        2 => 'ម្ភៃ',
        3 => 'សាមសិប',
        4 => 'សែសិប',
        5 => 'ហាសិប',
        6 => 'ហុកសិប',
        7 => 'ចិតសិប',
        8 => 'ប៉ែតសិប',
        9 => 'កៅសិប',
    ];

    /**
     * 250.00 USD → "Two hundred fifty dollars only"
     * 250.50 USD → "Two hundred fifty dollars and fifty cents only"
     */
    public function usd(float $amount): string
    {
        $amount = round(max(0.0, $amount), 2);
        $dollars = (int) floor($amount);
        $cents = (int) round(($amount - $dollars) * 100);

        if ($cents === 100) {
            $dollars++;
            $cents = 0;
        }

        $text = $this->englishInteger($dollars).' '.($dollars === 1 ? 'dollar' : 'dollars');

        if ($cents > 0) {
            $text .= ' and '.$this->englishInteger($cents).' '.($cents === 1 ? 'cent' : 'cents');
        }

        return ucfirst($text).' only';
    }

    /**
     * 615000 KHR → "ប្រាំមួយសែនមួយម៉ឺនប្រាំពាន់រៀលប៉ុណ្ណោះ"
     */
    public function khr(float $amount): string
    {
        $riel = (int) round(max(0.0, $amount));

        return $this->khmerInteger($riel).'រៀលប៉ុណ្ណោះ';
    }

    /**
     * 250.00 USD → "ពីររយហាសិបដុល្លារប៉ុណ្ណោះ"
     */
    public function usdKhmer(float $amount): string
    {
        $amount = round(max(0.0, $amount), 2);
        $dollars = (int) floor($amount);
        $cents = (int) round(($amount - $dollars) * 100);

        if ($cents === 100) {
            $dollars++;
            $cents = 0;
        }

        $text = $this->khmerInteger($dollars).'ដុល្លារ';

        if ($cents > 0) {
            $text .= $this->khmerInteger($cents).'សេន';
        }

        return $text.'ប៉ុណ្ណោះ';
    }

    public function englishInteger(int $number): string
    {
        if ($number <= 0) {
            return 'zero';
        }

        if ($number < 20) {
            return self::ONES[$number];
        }

        if ($number < 100) {
            $tens = intdiv($number, 10);
            $rest = $number % 10;

            return self::TENS[$tens].($rest > 0 ? '-'.self::ONES[$rest] : '');
        }

        if ($number < 1000) {
            $hundreds = intdiv($number, 100);
            $rest = $number % 100;

            return self::ONES[$hundreds].' hundred'.($rest > 0 ? ' '.$this->englishInteger($rest) : '');
        }

        foreach (self::SCALES as $value => $name) {
            if ($number >= $value) {
                $count = intdiv($number, $value);
                $rest = $number % $value;

                return $this->englishInteger($count).' '.$name
                    .($rest > 0 ? ' '.$this->englishInteger($rest) : '');
            }
        }

        return (string) $number;
    }

    /**
     * Khmer reading with the usual 10^5 "សែន" / 10^4 "ម៉ឺន" grouping.
     */
    public function khmerInteger(int $number): string
    {
        if ($number === 0) {
            return 'សូន្យ';
        }

        if ($number < 0) {
            return 'ដក'.$this->khmerInteger(-$number);
        }

        $scales = [
            1_000_000_000 => 'ពាន់លាន',
            1_000_000 => 'លាន',
            100_000 => 'សែន',
            10_000 => 'ម៉ឺន',
            1_000 => 'ពាន់',
            100 => 'រយ',
        ];

        $parts = [];

        foreach ($scales as $value => $word) {
            if ($number >= $value) {
                $count = intdiv($number, $value);
                $number %= $value;
                $parts[] = $this->khmerInteger($count).$word;
            }
        }

        if ($number >= 20) {
            $tens = intdiv($number, 10);
            $rest = $number % 10;
            $parts[] = self::KH_TENS[$tens].($rest > 0 ? self::KH_ONES[$rest] : '');
        } elseif ($number >= 10) {
            $rest = $number % 10;
            $parts[] = 'ដប់'.($rest > 0 ? self::KH_ONES[$rest] : '');
        } elseif ($number > 0) {
            $parts[] = self::KH_ONES[$number];
        }

        return implode('', $parts);
    }
}

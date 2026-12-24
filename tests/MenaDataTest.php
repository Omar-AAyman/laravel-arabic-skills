<?php

namespace Tests;

use App\Http\Requests\Concerns\NormalizesArabicInput;
use App\Support\SaudiData;
use PHPUnit\Framework\TestCase;

class MenaDataTest extends TestCase
{
    public function test_digit_normalizer_from_the_trait(): void
    {
        $this->assertSame('01001234567', NormalizerHost::normalizeDigits('٠١٠ ٠١٢٣-٤٥٦٧'));
        $this->assertSame('+201001234567', NormalizerHost::normalizeDigits("\u{200F}+20 (100) 123.4567"));
        $this->assertSame('29001150123456', NormalizerHost::normalizeDigits('۲۹۰۰۱۱۵۰۱۲۳۴۵۶'));
        $this->assertSame('EG380019000500000000263180002', NormalizerHost::normalizeDigits('EG38 0019 0005 0000 0000 2631 8000 2'));
    }

    public function test_digit_normalizer_removes_every_dash_and_invisible_character(): void
    {
        foreach (["010\u{2013}0123\u{2013}4567", "010\u{2011}01234567", "010\u{2212}01234567", "\u{200B}01001234567", "0100\u{200D}1234567\u{FEFF}"] as $typed) {
            $this->assertSame('01001234567', NormalizerHost::normalizeDigits($typed), json_encode($typed));
        }
    }

    public function test_saudi_id(): void
    {
        foreach (['100000000', '123456789', '298765432'] as $body) {
            $valid = $body.self::luhnCheckDigit($body);

            $this->assertTrue(SaudiData::isId($valid), $valid);
            $this->assertFalse(SaudiData::isId($body.(((int) substr($valid, -1) + 1) % 10)), 'wrong check digit');
        }

        $this->assertFalse(SaudiData::isId('3000000000'));
        $this->assertFalse(SaudiData::isId('12345'));
    }

    public function test_saudi_mobile(): void
    {
        foreach (['0551234567', '551234567', '+966551234567', '00966551234567', '966551234567'] as $mobile) {
            $this->assertSame('+966551234567', SaudiData::mobileE164($mobile), $mobile);
        }

        foreach (['0112345678', '055123456', '05512345678', '+201001234567', "0551234567\n"] as $mobile) {
            $this->assertNull(SaudiData::mobileE164($mobile), $mobile);
        }
    }

    public function test_saudi_iban(): void
    {
        $this->assertTrue(SaudiData::isIban('SA0380000000608010167519'));
        $this->assertTrue(SaudiData::isIban('sa0380000000608010167519'));

        foreach (['SA0480000000608010167519', 'SA038000000060801016751', 'EG380019000500000000263180002'] as $iban) {
            $this->assertFalse(SaudiData::isIban($iban), $iban);
        }
    }

    public function test_saudi_business_numbers(): void
    {
        $this->assertTrue(SaudiData::isVatNumber('300000000000003'));
        $this->assertFalse(SaudiData::isVatNumber('300000000000001'));
        $this->assertFalse(SaudiData::isVatNumber('30000000000003'));

        $this->assertTrue(SaudiData::isCommercialRegistration('1010000000'));
        $this->assertTrue(SaudiData::isCommercialRegistration('7000000000'));
        $this->assertFalse(SaudiData::isCommercialRegistration('101000000'));
    }

    private static function luhnCheckDigit(string $body): int
    {
        for ($digit = 0; $digit <= 9; $digit++) {
            $sum = 0;
            $number = strrev($body.$digit);

            foreach (str_split($number) as $position => $character) {
                $value = (int) $character;

                if ($position % 2 === 1) {
                    $value *= 2;
                    $value = $value > 9 ? $value - 9 : $value;
                }

                $sum += $value;
            }

            if ($sum % 10 === 0) {
                return $digit;
            }
        }

        throw new \LogicException('unreachable');
    }
}

final class NormalizerHost
{
    use NormalizesArabicInput;
}

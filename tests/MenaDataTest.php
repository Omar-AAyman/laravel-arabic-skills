<?php

namespace Tests;

use App\Http\Requests\Concerns\NormalizesArabicInput;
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

    public function test_saudi_id_check_from_the_reference(): void
    {
        $markdown = (string) file_get_contents(__DIR__.'/../plugins/laravel-arabic/skills/mena-data-laravel/references/saudi.md');
        $this->assertSame(1, preg_match('/```php\n(function isValidSaudiId.*?)```/s', $markdown, $match));

        if (! function_exists('isValidSaudiId')) {
            eval($match[1]);
        }

        foreach (['100000000', '123456789', '298765432'] as $body) {
            $valid = $body.self::luhnCheckDigit($body);

            $this->assertTrue(isValidSaudiId($valid), $valid);
            $this->assertFalse(isValidSaudiId(substr($valid, 0, 9).(((int) substr($valid, -1) + 1) % 10)), 'wrong check digit');
        }

        $this->assertFalse(isValidSaudiId('3000000000'));
        $this->assertFalse(isValidSaudiId('12345'));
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

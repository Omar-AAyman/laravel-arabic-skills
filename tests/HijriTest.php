<?php

namespace Tests;

use App\Support\Hijri;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HijriTest extends TestCase
{
    /**
     * Umm al-Qura dates documented in the skill.
     *
     * @return array<string, array{int, int, int, string}>
     */
    public static function knownDates(): array
    {
        return [
            '1 Muharram 1446' => [1446, 1, 1, '2024-07-07'],
            '1 Safar 1446' => [1446, 2, 1, '2024-08-05'],
            '1 Ramadan 1446' => [1446, 9, 1, '2025-03-01'],
            '1 Shawwal 1446' => [1446, 10, 1, '2025-03-30'],
            '1 Muharram 1447' => [1447, 1, 1, '2025-06-26'],
        ];
    }

    #[DataProvider('knownDates')]
    public function test_it_converts_both_ways(int $year, int $month, int $day, string $gregorian): void
    {
        $this->assertSame($gregorian, Hijri::toGregorian($year, $month, $day)->toDateString());
        $this->assertSame(['year' => $year, 'month' => $month, 'day' => $day], Hijri::fromGregorian($gregorian));
    }

    public function test_it_is_not_shifted_by_a_utc_server_timezone(): void
    {
        $previous = date_default_timezone_get();
        date_default_timezone_set('UTC');

        try {
            $this->assertSame('2025-03-01', Hijri::toGregorian(1446, 9, 1)->toDateString());
            $this->assertSame(['year' => 1446, 'month' => 9, 'day' => 1], Hijri::fromGregorian(CarbonImmutable::parse('2025-03-01 00:30', 'Asia/Riyadh')));
        } finally {
            date_default_timezone_set($previous);
        }
    }

    public function test_it_rejects_days_that_do_not_exist(): void
    {
        $this->assertFalse(Hijri::isValid(1446, 9, 30));
        $this->assertFalse(Hijri::isValid(1446, 13, 1));
        $this->assertTrue(Hijri::isValid(1446, 2, 30));
        $this->assertSame(30, Hijri::daysInMonth(1446, 2));
        $this->assertSame(29, Hijri::daysInMonth(1446, 9));

        $this->expectException(InvalidArgumentException::class);
        Hijri::toGregorian(1446, 9, 30);
    }

    public function test_formats_shown_in_the_skill(): void
    {
        $this->assertSame('1 رمضان 1446', Hijri::format('2025-03-01'));
        $this->assertSame('1 Ramadan 1446', Hijri::format('2025-03-01', 'd MMMM y', 'en'));
        $this->assertSame('١ رمضان ١٤٤٦', Hijri::format('2025-03-01', 'd MMMM y', 'ar-SA'));
        $this->assertSame('1446/09/01', Hijri::format('2025-03-01', 'y/MM/dd'));
        $this->assertSame('الثلاثاء 13 رجب 1448', Hijri::format('2026-12-22', 'EEEE d MMMM y'));
    }

    public function test_the_carbon_macro_from_the_skill(): void
    {
        $toHijri = function (string $pattern = 'd MMMM y'): string {
            return Hijri::format($this, $pattern);
        };

        Carbon::macro('toHijri', $toHijri);
        CarbonImmutable::macro('toHijri', $toHijri);

        $this->assertSame('1 رمضان 1446', Carbon::parse('2025-03-01')->toHijri());
        $this->assertSame('1446/09/01', CarbonImmutable::parse('2025-03-01')->toHijri('y/MM/dd'));
    }
}

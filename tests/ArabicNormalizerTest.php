<?php

namespace Tests;

use App\Support\ArabicNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ArabicNormalizerTest extends TestCase
{
    /**
     * @return array<string, array{?string, string}>
     */
    public static function cases(): array
    {
        return [
            'hamza on alef and diacritics' => ['أَحْمَد', 'احمد'],
            'alef below' => ['إسلام', 'اسلام'],
            'madda' => ['آمنة', 'امنه'],
            'ta marbuta' => ['مدرسة', 'مدرسه'],
            'alef maqsura' => ['مستشفى', 'مستشفي'],
            'tatweel' => ['كتــــاب', 'كتاب'],
            'shadda and tanwin' => ['محمّدٌ', 'محمد'],
            'superscript alef' => ['هٰذا', 'هذا'],
            'hamza on waw and ya' => ['مسؤول رئيس', 'مسوول رييس'],
            'persian letters' => ['کتاب ی', 'كتاب ي'],
            'arabic-indic digits' => ['طلب ١٢٣', 'طلب 123'],
            'persian digits' => ['۴۵', '45'],
            'bidi marks and spaces' => ["\u{200F}  مستشفى   الأمل \u{200E}", 'مستشفي الامل'],
            'latin is lowercased' => ['iPhone ١٥', 'iphone 15'],
            'leading non-breaking space' => ["\u{00A0}أحمد\u{00A0}", 'احمد'],
            'presentation forms copied from a pdf' => ["\u{FE83}\u{FEA3}\u{FEE4}\u{FEAA} \u{FEFB}", 'احمد لا'],
            'urdu heh' => ['مدرسہ', 'مدرسه'],
            'broken utf-8 keeps the rest' => ["أحمد \xB1 علي", 'احمد ? علي'],
            'null' => [null, ''],
        ];
    }

    #[DataProvider('cases')]
    public function test_it_normalizes(?string $input, string $expected): void
    {
        $this->assertSame($expected, ArabicNormalizer::normalize($input));
    }

    public function test_spelling_variants_from_the_skill_match_by_substring(): void
    {
        $stored = ArabicNormalizer::normalize('مستشفى الأمل');

        foreach (['مستشفي الامل', 'مُسْتَشْفَى الأَمَل', 'مستشفــى الامل'] as $query) {
            $this->assertStringContainsString(ArabicNormalizer::normalize($query), $stored, $query);
        }
    }
}

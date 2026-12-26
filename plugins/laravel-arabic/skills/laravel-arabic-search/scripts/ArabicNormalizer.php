<?php

namespace App\Support;

use Normalizer;

/**
 * Normalizes Arabic text for searching and matching (not for display).
 *
 *   ArabicNormalizer::normalize('أَحْمَد')       // احمد
 *   ArabicNormalizer::normalize('مدرسة')         // مدرسه
 *   ArabicNormalizer::normalize('مستشفى')        // مستشفي
 *   ArabicNormalizer::normalize('كتــــاب')      // كتاب
 *   ArabicNormalizer::normalize('طلب ١٢٣')       // طلب 123
 *
 * Apply the same function to the stored column and to the query.
 */
final class ArabicNormalizer
{
    private const REPLACEMENTS = [
        // alef forms → bare alef
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ٲ' => 'ا', 'ٳ' => 'ا',
        // ta marbuta → ha, alef maqsura → ya
        'ة' => 'ه', 'ى' => 'ي',
        // hamza on waw / ya → bare letter
        'ؤ' => 'و', 'ئ' => 'ي',
        // Persian / Urdu look-alikes that appear in pasted text
        'ک' => 'ك', 'ی' => 'ي', 'ې' => 'ي', 'ہ' => 'ه',
        // Arabic-Indic and Persian digits
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    public static function normalize(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        // Letter shapes copied from PDFs (ﺃﺣﻤﺪ, ﻻ) → ordinary letters. Normalizer comes with
        // ext-intl, or with the Symfony polyfill that Laravel already installs.
        $text = (string) Normalizer::normalize(mb_scrub($text, 'UTF-8'), Normalizer::FORM_KC);

        // Diacritics (tashkeel, incl. superscript alef and Quranic marks) and tatweel.
        $text = (string) preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}]/u', '', $text);

        $text = strtr($text, self::REPLACEMENTS);

        // Bidi and zero-width marks.
        $text = (string) preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $text);

        // Collapse whitespace (incl. non-breaking) and lowercase any Latin part.
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return mb_strtolower($text, 'UTF-8');
    }
}

<?php

namespace App\Http\Requests\Concerns;

/**
 * Converts Arabic-Indic and Persian digits to ASCII and strips separators
 * from the fields listed in $digitFields, before validation runs.
 *
 * Use in a FormRequest:
 *
 *     use NormalizesArabicInput;
 *     protected array $digitFields = ['national_id', 'phone', 'iban'];
 *
 * If the FormRequest already defines prepareForValidation(), call
 * $this->normalizeArabicInput() from it instead.
 */
trait NormalizesArabicInput
{
    protected function prepareForValidation(): void
    {
        $this->normalizeArabicInput();
    }

    protected function normalizeArabicInput(): void
    {
        $normalized = [];

        foreach ($this->digitFields ?? [] as $field) {
            $value = $this->input($field);

            if (is_string($value) || is_int($value)) {
                $normalized[$field] = static::normalizeDigits((string) $value);
            }
        }

        $this->merge($normalized);
    }

    /**
     * ٠١٢-٣٤٥ → 012345 ; ۰۱۲ ۳۴۵ → 012345 ; keeps a leading + and letters (IBAN).
     */
    public static function normalizeDigits(string $value): string
    {
        $value = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        // spaces (incl. non-breaking), dashes, dots, slashes, parentheses and bidi marks
        return (string) preg_replace('/[\s\x{00A0}\-\.\/\(\)\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', '', $value);
    }
}

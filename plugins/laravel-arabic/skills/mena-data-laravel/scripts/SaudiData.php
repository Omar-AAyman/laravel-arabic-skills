<?php

namespace App\Support;

/**
 * Format and check-digit checks for Saudi data. They do not tell you whether
 * a number was really issued; that needs an official service.
 *
 * Pass normalized input: ASCII digits, no spaces or dashes
 * (see NormalizesArabicInput).
 */
final class SaudiData
{
    /**
     * National ID (starts with 1) or iqama (starts with 2): 10 digits, the last is a Luhn check digit.
     */
    public static function isId(string $id): bool
    {
        if (! preg_match('/^[12]\d{9}$/D', $id)) {
            return false;
        }

        $sum = 0;

        foreach (str_split($id) as $index => $digit) {
            $value = (int) $digit;

            if ($index % 2 === 0) {
                $value *= 2;
                $value = $value > 9 ? $value - 9 : $value;
            }

            $sum += $value;
        }

        return $sum % 10 === 0;
    }

    /**
     * The mobile number as E.164 (+9665XXXXXXXX), or null when it is not a Saudi mobile.
     */
    public static function mobileE164(string $mobile): ?string
    {
        return preg_match('/^(?:\+966|00966|966)?0?(5\d{8})$/D', $mobile, $parts) ? '+966'.$parts[1] : null;
    }

    /**
     * SA + 22 characters, with the ISO 7064 mod 97 check.
     */
    public static function isIban(string $iban): bool
    {
        $iban = strtoupper($iban);

        if (! preg_match('/^SA\d{4}[A-Z0-9]{18}$/D', $iban)) {
            return false;
        }

        $remainder = 0;

        foreach (str_split(substr($iban, 4).substr($iban, 0, 4)) as $character) {
            $value = (string) (ctype_digit($character) ? $character : ord($character) - 55);
            $remainder = (int) ($remainder.$value) % 97;
        }

        return $remainder === 1;
    }

    /**
     * VAT registration number: 15 digits that start and end with 3.
     */
    public static function isVatNumber(string $vat): bool
    {
        return (bool) preg_match('/^3\d{13}3$/D', $vat);
    }

    /**
     * Commercial registration or unified national number: 10 digits.
     */
    public static function isCommercialRegistration(string $number): bool
    {
        return (bool) preg_match('/^\d{10}$/D', $number);
    }
}

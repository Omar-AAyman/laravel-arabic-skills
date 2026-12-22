# Saudi data

Package: `amenalseady11/laravel-saudi-validation` (national ID, iqama, mobile, IBAN with bank name, VAT, CR, postal code, national address short code; Arabic and English messages). Check its README for the exact rule names of the version you install.

## National ID and iqama - 10 digits

- First digit `1` = Saudi citizen (هوية وطنية), `2` = resident (إقامة).
- The last digit is a Luhn check digit. A hand-written check, if you cannot add the package:

```php
function isValidSaudiId(string $id): bool
{
    if (! preg_match('/^[12]\d{9}$/', $id)) {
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
```

## Mobile numbers

`05X XXX XXXX` locally (10 digits), `+966 5X XXX XXXX` internationally. Store E.164 (`+9665XXXXXXXX`).

## IBAN

24 characters: `SA` + 2 check digits + 2-digit bank code + 18-digit account. Mod 97 check.

## VAT registration number

15 digits, starting and ending with `3`. Required on tax invoices.

## Commercial registration (السجل التجاري)

10 digits.

## National address

Short address: 4 letters + 4 digits (e.g. `RRRD2929`). Full address: building number (4 digits), street, district, city, postal code (5 digits), additional number (4 digits). Use the Saudi National Address (SPL) API to verify when the business needs it.

## Money and tax

SAR, 2 decimals (halalas). VAT 15% standard rate. B2B and B2C invoices fall under ZATCA e-invoicing (Fatoora) phase 2 for most businesses: use a maintained ZATCA package for XML, QR and cryptographic stamping.

## Dates

Government and HR contexts often need Hijri (Umm al-Qura) dates next to Gregorian. Use the `hijri-dates-laravel` skill.

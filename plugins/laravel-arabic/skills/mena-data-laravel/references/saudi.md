# Saudi data

Copy [../scripts/SaudiData.php](../scripts/SaudiData.php) to `app/Support/SaudiData.php`. It has no dependencies. Run `NormalizesArabicInput` on the fields first, then use it in closures (or wrap each check in a rule class):

```php
use App\Support\SaudiData;
use Closure;

$check = fn (callable $passes, string $message): Closure => function (string $attribute, mixed $value, Closure $fail) use ($passes, $message): void {
    if (! is_string($value) || ! $passes($value)) {
        $fail($message)->translate();
    }
};

return [
    'national_id' => ['required', $check(SaudiData::isId(...), 'validation.saudi_id')],
    'mobile' => ['required', $check(fn (string $v): bool => SaudiData::mobileE164($v) !== null, 'validation.saudi_mobile')],
    'iban' => ['nullable', $check(SaudiData::isIban(...), 'validation.saudi_iban')],
    'vat_number' => ['nullable', $check(SaudiData::isVatNumber(...), 'validation.saudi_vat')],
    'cr_number' => ['nullable', $check(SaudiData::isCommercialRegistration(...), 'validation.saudi_cr')],
];
```

Add the messages to `lang/ar/validation.php` and `lang/en/validation.php`. These checks cover format and check digits only; whether a number was really issued needs an official service.

## National ID and iqama - 10 digits

- First digit `1` = Saudi citizen (هوية وطنية), `2` = resident (إقامة).
- The last digit is a Luhn check digit: `SaudiData::isId()`.

## Mobile numbers

`05X XXX XXXX` locally (10 digits), `+966 5X XXX XXXX` internationally. Store E.164 (`+9665XXXXXXXX`): `SaudiData::mobileE164()`.

## IBAN

24 characters: `SA` + 2 check digits + 2-digit bank code + 18-character account. Mod 97 check: `SaudiData::isIban()`.

## VAT registration number

15 digits, starting and ending with `3`. Required on tax invoices.

## Commercial registration (السجل التجاري)

10 digits. The unified national number (الرقم الموحد), which starts with `7`, is replacing the older registration number as the identifier of an establishment ([SAMA rulebook](https://rulebook.sama.gov.sa/en/node/4875)). Existing records still hold older numbers, so do not require the `7`; when the business needs both, give each its own column.

## National address

Short address: 4 letters + 4 digits (e.g. `RRRD2929`). Full address: building number (4 digits), street, district, city, postal code (5 digits), additional number (4 digits). Use the Saudi National Address (SPL) API to verify when the business needs it.

## Money and tax

SAR, 2 decimals (halalas). VAT 15% standard rate. B2B and B2C invoices fall under ZATCA e-invoicing (Fatoora) phase 2 for most businesses: use a maintained ZATCA package for XML, QR and cryptographic stamping.

## Dates

Government and HR contexts often need Hijri (Umm al-Qura) dates next to Gregorian. Use the `hijri-dates-laravel` skill.

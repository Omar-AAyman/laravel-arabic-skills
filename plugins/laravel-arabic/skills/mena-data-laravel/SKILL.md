---
name: mena-data-laravel
description: Use when a Laravel app collects, validates or stores Egyptian or Saudi personal and business data - national IDs and iqamas, mobile and landline numbers, IBANs, VAT and tax numbers, postal codes and addresses, Arabic-Indic digits in form input, money in EGP or SAR - or when designing the database columns, uniqueness, encryption and search for that data.
---

# Egyptian and Saudi data in Laravel

Most bugs with MENA data come from three habits: validating with a regex that ignores how people actually type, storing the raw input instead of one normalized form, and treating identifiers as numbers. Fix all three.

## 1. Normalize input before validation

People type Arabic-Indic digits (٠١٢٣٤٥٦٧٨٩) or Persian digits (۰۱۲۳) from phone keyboards, add spaces and dashes, and paste invisible direction marks. Convert before the rules run, in the Form Request:

```php
use App\Http\Requests\Concerns\NormalizesArabicInput;

class StoreCustomerRequest extends FormRequest
{
    use NormalizesArabicInput;

    /** @var list<string> */
    protected array $digitFields = ['national_id', 'phone', 'iban', 'tax_number'];
}
```

The trait is in [scripts/NormalizesArabicInput.php](scripts/NormalizesArabicInput.php): it converts the digits and strips spaces, dashes and invisible marks from the listed fields in `prepareForValidation()`. Copy it into `app/Http/Requests/Concerns/`.

## 2. Validate with real rules, not `digits:14`

Use tested rules instead of regexes copied from a forum:

- Egypt: `composer require omar-aayman/laravel-egypt-validation` - national ID (with birth date, gender, governorate), mobile with operator, landline, IBAN, tax number, licence plate, postal code. Details in [references/egypt.md](references/egypt.md).
- Saudi Arabia: copy [scripts/SaudiData.php](scripts/SaudiData.php) to `app/Support/` - national ID and iqama with the check digit, mobile to E.164, IBAN, VAT and CR numbers. How to use it in rules is in [references/saudi.md](references/saudi.md).
- Any country's phone numbers: `propaganistas/laravel-phone` (`'phone' => 'phone:EG,SA'`).

```php
'national_id' => ['required', (new EgyptianNationalId)->minAge(18)],
'phone'       => ['required', 'egyptian_mobile'],
'iban'        => ['nullable', 'egyptian_iban'],
```

## 3. Store one normalized form

| Data | Column | Store as |
| --- | --- | --- |
| Phone numbers | `string(16)` | E.164: `+201001234567`, `+966501234567` |
| National ID / iqama | `string(14)` / `string(10)` | digits only, never `integer` (leading zeros, overflow, accidental maths) |
| IBAN | `string(34)` | uppercase, no spaces: `EG38…`, `SA03…` |
| Tax / VAT / CR numbers | `string` | digits only |
| Money | `bigInteger` (or `unsignedBigInteger`) | minor units: piasters (EGP × 100), halalas (SAR × 100) plus a `currency` column |

Store E.164 and display the local form: a user who types `010 0123 4567` today and `+20 100 123 4567` tomorrow must hit the same unique index. Add the unique index on the normalized column, not on raw input.

## 4. Protect identity numbers

National IDs and iqamas are sensitive personal data (Egypt's Personal Data Protection Law 151/2020, Saudi PDPL).

- Encrypt at rest with the `encrypted` cast.
- An encrypted column cannot be searched or made unique, so add a blind index next to it:

```php
protected function casts(): array
{
    return ['national_id' => 'encrypted'];
}

protected static function booted(): void
{
    static::saving(function (Customer $customer): void {
        // Keep null as null: the hash of an empty value would break the unique index on the second row.
        $customer->national_id_hash = $customer->national_id === null
            ? null
            : hash_hmac('sha256', $customer->national_id, config('app.key'));
    });
}

// unique index on national_id_hash; lookups:
Customer::where('national_id_hash', hash_hmac('sha256', $input, config('app.key')))->first();
```

Normalize `$input` first (section 1); a hash only matches when the digits are identical.

- Mask in the UI and logs (`29001••••••456`), exclude from `toArray()` with `$hidden`, and never put them in URLs.
- Rotating `APP_KEY` breaks both the encryption and the hashes; plan re-encryption (Laravel's `APP_PREVIOUS_KEYS` handles the decryption side).

## 5. Money, VAT and display

- VAT rates: Saudi Arabia 15%, Egypt 14% (standard rates; check the client's product category for exemptions). Keep the rate in config or the database, not in code.
- Calculate on integers in minor units and round once, at the line or invoice level the tax authority expects.
- Display with `Number::currency($minor / 100, 'SAR', 'ar-SA')`. Saudi invoices that must comply with ZATCA e-invoicing (Fatoora) and Egyptian ones under the ETA e-invoice system need a dedicated package; do not hand-roll the XML, QR or signing.

## 6. Tests to write

- A request with Arabic-Indic digits and spaces passes and is stored normalized.
- The same phone typed in two formats is rejected as a duplicate.
- An invalid national ID (impossible birth date, wrong governorate, wrong Saudi check digit) is rejected with the Arabic message when the locale is `ar`.
- The national ID never appears in JSON responses or logs.

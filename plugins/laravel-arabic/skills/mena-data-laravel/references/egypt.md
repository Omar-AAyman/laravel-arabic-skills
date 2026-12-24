# Egyptian data

Package: `omar-aayman/laravel-egypt-validation` 1.2 or later (Laravel 12 and 13). String rules and rule objects, Arabic and English messages, all accept Arabic-Indic digits.

## National ID (الرقم القومي) - 14 digits

| Digits | Meaning |
| --- | --- |
| 1 | Century of birth: `2` = 1900s, `3` = 2000s |
| 2–7 | Birth date `YYMMDD` |
| 8–9 | Governorate code (`01` Cairo, `02` Alexandria, `21` Giza, `88` born abroad, …) |
| 10–13 | Sequence; digit 13 is odd for males, even for females |
| 14 | Check digit (algorithm not officially published - do not reject IDs on it) |

```php
'national_id' => ['required', 'egyptian_national_id'],
'national_id' => [(new EgyptianNationalId)->minAge(21)->female()],

$id = Egypt::nationalId($request->national_id);
$id->birthDate;            // CarbonImmutable
$id->gender;               // Gender::Male / Gender::Female
$id->governorate->nameAr(); // القاهرة
```

Use the parsed birth date and gender to pre-fill or cross-check the form instead of asking twice.

## Mobile numbers

`010` Vodafone, `011` e& (Etisalat), `012` Orange, `015` WE; 11 digits locally (`01X XXXX XXXX`), `+20 1X XXXX XXXX` internationally.

```php
'phone' => ['required', 'egyptian_mobile'],
'phone' => [(new EgyptianMobile)->operators(MobileOperator::Vodafone)],

Egypt::mobile('0100 123 4567')->e164(); // +201001234567 - store this
```

Number portability means the prefix shows the original operator, not necessarily the current one. Do not route SMS by prefix.

## Landlines

`02` + 8 digits (Greater Cairo: Cairo, Giza, south Qalyubia), `03` + 7 digits (Alexandria), other governorates a two-digit area code + 7 digits (`088` Asyut, `050` Mansoura, `040` Tanta …). Rule: `egyptian_landline`; either kind: `egyptian_phone`.

## IBAN

29 characters: `EG` + 2 check digits + 4 bank + 4 branch + 17 account. Validated with the ISO 7064 mod 97 check (`egyptian_iban`). `Egypt::iban($v)->bankCode()` gives the bank code.

## Tax registration number (رقم التسجيل الضريبي)

9 digits, often written `123-456-789` (`egyptian_tax_number`). Needed on B2B invoices and for the ETA e-invoicing system.

## Licence plates (لوحات المركبات)

1 to 3 Arabic letters and a number of 1 to 4 digits (`egyptian_licence_plate`). Do not require three letters and four digits: Cairo has three digits, Giza two letters, and plates sold at auction can be as short as `هـ 3`.

```php
Egypt::licencePlate('١٢٣٤ س ا ب')?->formatted(); // س أ ب 1234 - store this
```

## Postal code

7 digits in the current national system, such as `3759914` ([UPU addressing sheet](https://www.upu.int/UPU/media/upu/PostalEntitiesFiles/addressingUnit/egyEn.pdf)). Many addresses still carry the older 5-digit code, so accept both (`egyptian_postal_code`) and use a `string(7)` column.

## Money

EGP, 2 decimals (piasters). VAT 14% standard rate.

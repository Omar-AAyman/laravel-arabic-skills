---
name: hijri-dates-laravel
description: Use when a Laravel or Filament app needs Hijri (Islamic, Umm al-Qura) dates - showing Hijri next to Gregorian, letting users enter a Hijri date of birth or iqama expiry, converting between calendars, Ramadan or Hajj date logic, or fixing Hijri dates that are off by a day or two.
---

# Hijri dates in Laravel

## The rules that prevent most bugs

1. **Store Gregorian, always.** Keep `date` / `datetime` columns in Gregorian. Hijri is a display and input format, converted at the edges. Queries, sorting, age and expiry maths stay simple and correct.
2. **Use Umm al-Qura for Saudi Arabia.** It is the official Saudi calendar and what government documents (iqama, passport, HR records) show. "Tabular" or "civil" Islamic calendars used by many JavaScript date libraries drift from it by one or two days in some months. A date picker that disagrees with the official calendar produces wrong dates of birth and wrong expiry dates.
3. **Convert at noon in the user's timezone.** Converting midnight in UTC lands on the previous day for Saudi Arabia (UTC+3). The helper below does this for you.
4. **Validate the day.** Hijri months have 29 or 30 days and it changes year to year (Ramadan 1446 had 29 days). 30 Ramadan 1446 does not exist and must be rejected, not silently rolled into Shawwal.

## The helper

PHP's `intl` extension already includes Umm al-Qura (`@calendar=islamic-umalqura`), so no package is needed. Copy [scripts/Hijri.php](scripts/Hijri.php) to `app/Support/Hijri.php`:

```php
use App\Support\Hijri;

Hijri::format('2025-03-01');                  // 1 رمضان 1446
Hijri::format($user->birth_date, 'y/MM/dd');  // 1410/06/18
Hijri::format(now(), 'EEEE d MMMM y');        // الثلاثاء 13 رجب 1448
Hijri::format($date, 'd MMMM y', 'en');       // 1 Ramadan 1446

Hijri::fromGregorian('2025-03-01');           // ['year' => 1446, 'month' => 9, 'day' => 1]
Hijri::toGregorian(1446, 9, 1);               // CarbonImmutable 2025-03-01
Hijri::isValid(1446, 9, 30);                  // false (29-day month)
Hijri::daysInMonth(1446, 2);                  // 30
```

Use `ar-SA` as the locale to get Arabic-Indic digits (`١ رمضان ١٤٤٦`), `ar` for Western digits.

Check `ext-intl` is installed in every environment (`php -m | grep intl`); add `"ext-intl": "*"` to `composer.json` so a missing extension fails at install time instead of in production.

## Showing both calendars

Add an accessor or a Carbon macro rather than formatting in every view:

```php
// AppServiceProvider::boot()
// A regular closure (not fn () =>) so Carbon can bind $this to the date.
$toHijri = function (string $pattern = 'd MMMM y'): string {
    return Hijri::format($this, $pattern);
};

Carbon::macro('toHijri', $toHijri);
CarbonImmutable::macro('toHijri', $toHijri);

// Blade
{{ $iqama->expires_at->translatedFormat('j F Y') }} ({{ $iqama->expires_at->toHijri() }} هـ)
```

## Accepting Hijri input

Ask for year, month and day as three fields (or a Hijri picker that is verified against Umm al-Qura), validate, then convert and store the Gregorian date:

```php
public function rules(): array
{
    return [
        'hijri_year' => ['required', 'integer', 'between:1300,1500'],
        'hijri_month' => ['required', 'integer', 'between:1,12'],
        'hijri_day' => ['required', 'integer', 'between:1,30'],
    ];
}

public function after(): array
{
    return [function (Validator $validator): void {
        if (! Hijri::isValid((int) $this->hijri_year, (int) $this->hijri_month, (int) $this->hijri_day)) {
            $validator->errors()->add('hijri_day', __('validation.hijri_date'));
        }
    }];
}

// in the controller
$birthDate = Hijri::toGregorian($request->integer('hijri_year'), $request->integer('hijri_month'), $request->integer('hijri_day'));
```

Hijri month names for a select: `محرم، صفر، ربيع الأول، ربيع الآخر، جمادى الأولى، جمادى الآخرة، رجب، شعبان، رمضان، شوال، ذو القعدة، ذو الحجة`.

## Filament

- Display: `TextColumn::make('expires_at')->formatStateUsing(fn ($state) => $state ? Hijri::format($state) : null)` or `->description(fn ($record) => Hijri::format($record->expires_at))` to show both.
- Input: a Hijri picker plugin works for entry, but **test it against Umm al-Qura before shipping**: pick the first and last day of several months (e.g. 1 Safar 1446 = 5 Aug 2024, 1 Ramadan 1446 = 1 Mar 2025, 1 Muharram 1447 = 26 Jun 2025) and compare the stored Gregorian date. If it disagrees, use three select fields validated with `Hijri::isValid()`.

## Business logic

- Religious occasions (Ramadan working hours, Eid holidays) are announced by moon sighting and can differ from the Umm al-Qura calendar by a day. Keep the actual holiday dates as admin-editable data, and use the calendar only as the default.
- Age and expiry: compare Gregorian dates. An iqama "expiring 1448/07/13" is stored as its Gregorian equivalent and checked with `now()->greaterThan(...)`.

## Tests to write

Pin a few known conversions so an ICU or code change cannot shift dates silently:

| Hijri | Gregorian |
| --- | --- |
| 1 Muharram 1446 | 2024-07-07 |
| 1 Ramadan 1446 | 2025-03-01 |
| 1 Shawwal 1446 | 2025-03-30 |
| 1 Muharram 1447 | 2025-06-26 |

And one test that 30 Ramadan 1446 is rejected.

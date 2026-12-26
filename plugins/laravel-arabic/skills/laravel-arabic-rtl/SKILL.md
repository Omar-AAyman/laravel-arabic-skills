---
name: laravel-arabic-rtl
description: Use when adding Arabic or right-to-left (RTL) support to a Laravel app, or fixing it - translation files, locale switching, Blade and Tailwind RTL layout, Filament panels in Arabic, Arabic pluralization, numbers and dates, PDFs and emails, and writing Arabic UI text. Also use when an Arabic screen looks broken (mirrored icons, misplaced punctuation, English text jumping around) or when Arabic strings are missing.
---

# Arabic and RTL in Laravel

Goal: an Arabic version of the app that feels native, not an English layout with Arabic words in it. Work through the sections that apply; skip the rest.

## 1. Locale and translation files

- `config/app.php`: `'locale' => env('APP_LOCALE', 'ar')` and `'fallback_locale' => 'en'` (or the reverse for an English-first app). The fallback is what users see when a key is missing, so keep the fallback complete.
- Publish the framework strings once: `php artisan lang:publish`. For ready Arabic versions of `validation.php`, `auth.php`, `passwords.php` and `pagination.php`, use `laravel-lang/common` (`composer require laravel-lang/common --dev`, then `php artisan lang:add ar`) instead of translating them by hand.
- Short keys go in `lang/ar/*.php` grouped by screen or domain (`lang/ar/orders.php` → `__('orders.status.shipped')`). Full-sentence keys go in `lang/ar.json`. Pick one style per project and keep it.
- Put Arabic field names in `lang/ar/validation.php` under `'attributes'` (`'email' => 'البريد الإلكتروني'`), so every validation message reads correctly without per-request overrides.
- Find missing keys before release with [scripts/missing-translations.php](scripts/missing-translations.php): `php missing-translations.php lang/en lang/ar` lists every key present in English and absent in Arabic (PHP and JSON files). Run it in CI.

## 2. Switching the locale per request

Set the locale in middleware, in this order: an explicit choice (route segment or `?lang=`), the signed-in user's saved preference, the session, then `Accept-Language`, then the app default. Only accept locales you support:

```php
public function handle(Request $request, Closure $next): Response
{
    $supported = ['ar', 'en'];

    $locale = collect([
        $request->route('locale'),
        $request->query('lang'),
        $request->user()?->locale,
        $request->session()->get('locale'),
        $request->getPreferredLanguage($supported),
    ])->first(fn (mixed $candidate): bool => in_array($candidate, $supported, true));

    app()->setLocale($locale ?? config('app.locale'));

    return $next($request);
}
```

For APIs consumed by mobile apps, read `Accept-Language` only and never store locale in the session. Queued jobs, notifications and mail do not inherit the request locale: use `Notification::locale('ar')`, `Mail::to($user)->locale($user->locale)`, or implement `HasLocalePreference` on the notifiable.

## 3. Layout direction in Blade

```blade
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
```

Then build every layout with **logical** properties so one stylesheet serves both directions:

| Avoid | Use (Tailwind) | CSS |
| --- | --- | --- |
| `ml-4` / `mr-4` | `ms-4` / `me-4` | `margin-inline-start/end` |
| `pl-4` / `pr-4` | `ps-4` / `pe-4` | `padding-inline-start/end` |
| `left-0` / `right-0` | `start-0` / `end-0` | `inset-inline-start/end` |
| `text-left` / `text-right` | `text-start` / `text-end` | `text-align: start/end` |
| `border-l` / `rounded-l-lg` | `border-s` / `rounded-s-lg` | logical border and radius |

- Mirror icons that point somewhere (back/next arrows, chevrons, "send", breadcrumbs separators): `rtl:rotate-180` or `rtl:-scale-x-100`. Do **not** mirror logos, media play/pause, clocks, checkmarks, or charts' time axis.
- Use `rtl:` / `ltr:` variants only for the few cases logical utilities cannot express. If you find yourself writing many, the layout is using physical properties somewhere.
- Flex and grid already follow `dir`; `flex-row-reverse` hacks for RTL are a bug.

## 4. Mixed Arabic and English text (bidi)

Latin fragments inside Arabic sentences (emails, phone numbers, order IDs, code, URLs, prices with a Latin currency code) are the most common source of "the punctuation is in the wrong place" bugs.

- Wrap them: `<bdi>{{ $order->reference }}</bdi>` or `<span dir="ltr">…</span>` for values that must read left-to-right.
- Inputs whose value is always Latin get `dir="ltr"` (email, URL, phone, IBAN, code) while the label stays RTL.
- User-generated content of unknown language: `dir="auto"` on the element, or `unicode-bidi: plaintext` in CSS.
- In plain-text contexts (SMS, notifications, CSV), you cannot use markup; put the Latin value at the end of the sentence or on its own line.

## 5. Filament panels

- Filament switches the whole panel to RTL by itself when the locale is Arabic (it reads the direction from its own `ar` translation files). Set the locale with a middleware added to the panel: `->middleware([SetLocale::class])`, placed after the session middleware.
- Use an Arabic-capable font on the panel: `->font('IBM Plex Sans Arabic')` (or Cairo, Tajawal, Noto Sans Arabic). The default Inter has no Arabic glyphs and the browser falls back to a mismatched system font.
- Translate every label you define: resources (`getModelLabel()`, `getPluralModelLabel()`, `getNavigationLabel()`), form fields and columns (`->label(__('orders.fields.total'))`), actions, notifications, and enum labels via `HasLabel::getLabel()`. Untranslated labels are the most visible defect in an Arabic panel.
- See [references/filament.md](references/filament.md) for a language switcher, table and chart details, and common RTL glitches.

## 6. Plurals, numbers and dates

Arabic has six plural forms and Laravel supports all of them. With the locale set to `ar`, give `trans_choice` six variants in this order: zero, one, two, few (3–10), many (11–99), other (100+):

```php
// lang/ar/orders.php
'count' => 'لا توجد طلبات|طلب واحد|طلبان|:count طلبات|:count طلبًا|:count طلب',

trans_choice('orders.count', 0);   // لا توجد طلبات
trans_choice('orders.count', 7);   // 7 طلبات
trans_choice('orders.count', 25);  // 25 طلبًا
trans_choice('orders.count', 100); // 100 طلب
```

Two forms copied from English (`طلب|طلبات`) produce wrong Arabic for 0, 2 and 11+.

- Numbers: `Number::format($value, locale: 'ar-EG')` and `ar-SA` print Arabic-Indic digits (١٢٣); plain `ar` and `ar@numbers=latn` print Western digits (123). Ask which the client wants: many Saudi and Egyptian products use Western digits in the UI. Never mix both on one screen.
- Money: `Number::currency($amount, 'SAR', 'ar-SA')` → `‏١٬٥٠٠٫٠٠ ر.س.‏`. Store money as integer minor units (halalas, piasters).
- Dates: `$date->locale('ar')->translatedFormat('j F Y')` → `22 ديسمبر 2026`. Carbon's `diffForHumans()` is localized once the app locale is `ar`. For Hijri dates use the `hijri-dates-laravel` skill.
- Accept Arabic-Indic digits in every numeric input; normalize them to ASCII before validation (see the `mena-data-laravel` skill).

## 7. PDFs and emails

- dompdf does not shape Arabic letters (they come out disconnected and left-to-right). Use a renderer with proper text shaping: Browsershot or Gotenberg (headless Chromium), or mPDF with an Arabic font.
- Mail templates: set `dir="rtl"` and `text-align: right` inline on the outer table; many email clients ignore `<html dir>`. Test in Gmail web and Outlook.

## 8. Writing the Arabic UI text

Read [references/ui-copy.md](references/ui-copy.md) before writing or reviewing Arabic strings. The essentials:

- Use clear Modern Standard Arabic for product UI unless the brand chose a dialect.
- Keep text gender-neutral: labels as verbal nouns (`إدخال كلمة المرور`, `حفظ التغييرات`), messages addressed to no gender (`تم حفظ التغييرات`, `يُرجى إدخال البريد الإلكتروني`), never `أنت`/`أنتِ` guesses.
- Avoid translated-from-English patterns: `قم بـ`, `الخاص بك`, `من قبل`, `يتم` on every line.
- Keep terms consistent: one Arabic word per concept across the whole app (a glossary file helps).

## 9. Checks before shipping

1. Run the missing-translations script for every locale pair.
2. Open each main screen in Arabic at desktop and mobile widths: no horizontal scrolling, no clipped text, icons mirrored correctly, nothing using `left`/`right` where it should follow direction.
3. Check forms with Arabic-Indic digits, long Arabic names and mixed Arabic and English values.
4. Check one email, one PDF and one notification in Arabic.
5. Write feature tests that set the locale to `ar` and assert a translated string, so a missing key fails CI.

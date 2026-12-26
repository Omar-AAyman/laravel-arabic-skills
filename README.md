# Laravel Arabic Skills

[![Tests](https://github.com/Omar-AAyman/laravel-arabic-skills/actions/workflows/tests.yml/badge.svg)](https://github.com/Omar-AAyman/laravel-arabic-skills/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

Agent skills that teach Claude Code (and other `SKILL.md` agents) how to build **Arabic, RTL and Middle East features in Laravel and Filament** the way an experienced MENA developer would.

[العربية ↓](#بالعربية)

| Skill | Use it for |
| --- | --- |
| [`laravel-arabic-rtl`](plugins/laravel-arabic/skills/laravel-arabic-rtl/SKILL.md) | Translation files and locale switching, RTL layout with Tailwind logical utilities, bidi text, Filament panels in Arabic, the six Arabic plural forms, numbers and dates, PDFs and emails, gender-neutral Arabic UI copy, and a missing-translations checker for CI |
| [`mena-data-laravel`](plugins/laravel-arabic/skills/mena-data-laravel/SKILL.md) | Egyptian and Saudi national IDs, iqamas, phones, IBANs, VAT and tax numbers, Arabic-Indic digits in input, E.164 storage, encrypting IDs with a searchable blind index, money and VAT |
| [`hijri-dates-laravel`](plugins/laravel-arabic/skills/hijri-dates-laravel/SKILL.md) | Umm al-Qura Hijri dates with PHP `intl` only: display, Hijri input, validation of 29/30-day months, the off-by-one timezone bug, Filament columns, and how to check a Hijri date picker |
| [`laravel-arabic-search`](plugins/laravel-arabic/skills/laravel-arabic-search/SKILL.md) | Arabic search that finds `احمد` for `أحمد`, `مدرسه` for `مدرسة` and ignores diacritics and tatweel: a normalizer, shadow columns, LIKE vs FULLTEXT vs Scout, and Filament table search |

## Install

In Claude Code:

```
/plugin marketplace add Omar-AAyman/laravel-arabic-skills
/plugin install laravel-arabic@laravel-arabic-skills
```

Or from the shell:

```bash
claude plugin marketplace add Omar-AAyman/laravel-arabic-skills
claude plugin install laravel-arabic@laravel-arabic-skills
```

Add `--scope project` to the install command to share the plugin with everyone working on the repository.

Other agents that read `SKILL.md` files (Codex, Cursor and others): copy the folders in [`plugins/laravel-arabic/skills`](plugins/laravel-arabic/skills) into the agent's skills directory.

## What makes these different

- **Written from production Laravel work in Egypt and Saudi Arabia**, not translated from generic i18n advice.
- **Every piece of code in the skills is tested.** The helpers the skills tell the agent to copy (`Hijri`, `ArabicNormalizer`, `NormalizesArabicInput`, `SaudiData`, the missing-translations script, the Arabic plural line) are run by [the test suite](tests) on PHP 8.2–8.4 in CI. The Hijri dates are pinned against the official Umm al-Qura calendar.
- **Small and focused.** Each skill loads only when the task needs it.

## Examples of what the agent then does

- "Add Arabic to this Filament panel" → sets the locale per user, loads an Arabic font, translates resource and field labels, and fixes physical `left`/`right` CSS.
- "Users can't find products when they type احمد" → adds the normalizer, a `name_search` column with a backfill, and a Filament search override, with a test for the spelling variants.
- "Show the iqama expiry in Hijri too" → stores Gregorian, formats with Umm al-Qura, and adds a Carbon macro.
- "Validate Egyptian national IDs and phones" → normalizes Arabic-Indic digits, uses real rules, stores E.164, and encrypts the ID with a blind index.

## Related package

[`omar-aayman/laravel-egypt-validation`](https://github.com/Omar-AAyman/laravel-egypt-validation): validation rules for Egyptian national IDs, mobiles, landlines, IBANs, tax numbers, licence plates and postal codes, used by the `mena-data-laravel` skill.

## Contributing

Corrections and new skills are welcome. Code shown in a skill should live in its `scripts/` folder or be extracted in a test, so it stays verified.

```bash
composer install
vendor/bin/phpunit
```

## License

MIT

---

<div dir="rtl">

## بالعربية

مهارات (Skills) لـ Claude Code ولأي وكيل يقرأ ملفات `SKILL.md`، تعلّمه بناء مزايا **العربية واتجاه RTL وبيانات مصر والسعودية في Laravel و Filament** كما يبنيها مطوّر خبير في المنطقة.

| المهارة | الاستخدام |
| --- | --- |
| `laravel-arabic-rtl` | ملفات الترجمة وتبديل اللغة، وتخطيط RTL، والنصوص المختلطة، ولوحات Filament بالعربية، وصيغ الجمع العربية الست، والأرقام والتواريخ، وكتابة نصوص الواجهة بفصحى محايدة للجنسين |
| `mena-data-laravel` | الرقم القومي المصري والهوية والإقامة السعودية، وأرقام الهاتف، والآيبان، والأرقام الضريبية، والأرقام العربية في المدخلات، وتشفير أرقام الهوية مع إمكانية البحث |
| `hijri-dates-laravel` | التاريخ الهجري بتقويم أم القرى باستخدام `intl` فقط: العرض والإدخال والتحقق من أيام الشهر وتجنّب انزياح اليوم بسبب المنطقة الزمنية |
| `laravel-arabic-search` | بحث عربي يجد «احمد» عند كتابة «أحمد» و«مدرسه» عند كتابة «مدرسة» ويتجاهل التشكيل والتطويل |

### التثبيت

```
/plugin marketplace add Omar-AAyman/laravel-arabic-skills
/plugin install laravel-arabic@laravel-arabic-skills
```

كل الأكواد الواردة في المهارات مختبرة آليًا، والتواريخ الهجرية مطابقة لتقويم أم القرى الرسمي.

</div>

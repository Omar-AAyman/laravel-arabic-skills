---
name: laravel-arabic-search
description: Use when Arabic search in a Laravel app misses results - searching names, products or addresses in Arabic, hamza and alef variants (أحمد / احمد), ta marbuta and alef maqsura (مدرسة / مدرسه, مستشفى / مستشفي), diacritics and tatweel, Arabic-Indic digits - or when choosing between LIKE, MySQL FULLTEXT and Scout (Meilisearch, Typesense) for Arabic content.
---

# Arabic search in Laravel

Arabic users type the same word in several spellings. `أحمد`, `احمد` and `إحمد` are one name to them; `مدرسة` and `مدرسه` one word; `مستشفى` and `مستشفي` too. Some text has diacritics or tatweel (`كتــــاب`). A plain `LIKE '%…%'` treats each spelling as different, so users "can't find" records that exist.

The fix is to normalize both sides: what you store for searching and what the user types.

## 1. Normalize

Copy [scripts/ArabicNormalizer.php](scripts/ArabicNormalizer.php) to `app/Support/`. It:

- removes diacritics (fatha, damma, kasra, sukun, shadda, tanwin, superscript alef, Quranic marks) and tatweel;
- maps `أ إ آ ٱ` → `ا`, `ة` → `ه`, `ى` → `ي`, `ؤ` → `و`, `ئ` → `ي`;
- turns the letter shapes that come out of copied PDFs (`ﺃﺣﻤﺪ`) back into ordinary letters;
- maps Persian and Urdu look-alikes (`ک ی ہ`) to Arabic letters and Arabic-Indic digits to ASCII;
- strips bidi and zero-width marks, collapses spaces, lowercases Latin text.

This is for matching only. Always display the original text.

## 2. Store a normalized shadow column

```php
// migration
$table->string('name_search')->index();

// model
protected static function booted(): void
{
    static::saving(function (Product $product): void {
        $product->name_search = ArabicNormalizer::normalize($product->name);
    });
}

// query scope
public function scopeSearch(Builder $query, ?string $term): Builder
{
    $normalized = ArabicNormalizer::normalize($term);

    return $normalized === ''
        ? $query
        : $query->where('name_search', 'like', '%'.addcslashes($normalized, '%_\\').'%');
}
```

Backfill existing rows once with a chunked command (`Product::query()->chunkById(500, fn ($rows) => $rows->each->save())`, or update the column directly to avoid events and timestamps).

If you change the normalizer later, backfill again: stored text and queries must go through the same version.

For several columns (name, description, SKU), either one shadow column per field or one combined `search_text` column.

## 3. Pick the search engine by size and need

| Need | Use |
| --- | --- |
| A few thousand rows, admin tables | The shadow column + `LIKE`. Prefix search (`'term%'`) can use the index; contains search (`'%term%'`) scans |
| Tens of thousands to millions of rows, word search | MySQL `FULLTEXT` on the shadow column, queried with `whereFullText()`. Mind `innodb_ft_min_token_size` (default 3): two-letter Arabic words are ignored unless you lower it and rebuild the index |
| Typo tolerance, ranking, facets, instant search | Laravel Scout with Meilisearch or Typesense. Send the normalized text in `toSearchableArray()` as well as the original, so the engine and your normalizer agree |

Do not rely on the database collation to fold Arabic letters. On MySQL, `utf8mb4_0900_ai_ci` and `utf8mb4_unicode_ci` ignore diacritics but do not treat `أ` and `ا`, `ة` and `ه`, or `ى` and `ي` as equal, and `utf8mb4_general_ci` does not even ignore diacritics.

## 4. Filament tables

Filament's `->searchable()` searches the raw column. Point it at the shadow column:

```php
TextColumn::make('name')
    ->searchable(query: fn (Builder $query, string $search): Builder => $query->search($search)),
```

## 5. Names of people

- Also match with and without `ال` for words like `العتيبي` / `عتيبي` when searching family names: add a second normalized form without the leading `ال`, or strip it in both normalizations if the domain allows.
- `عبد الله` / `عبدالله`: decide whether to remove spaces after `عبد` in both the stored and the query text.
- Latin transliterations (`Mohamed`, `Muhammad`, `Mohammed`) are a different problem: store the English name separately and search both columns.

## 6. Tests to write

```php
public function test_arabic_spelling_variants_find_the_same_product(): void
{
    $product = Product::factory()->create(['name' => 'مستشفى الأمل']);

    foreach (['مستشفي الامل', 'مُسْتَشْفَى الأَمَل', 'مستشفــى الامل'] as $query) {
        $this->assertTrue(Product::search($query)->whereKey($product->id)->exists(), $query);
    }
}
```

Add a case with Arabic-Indic digits (`طلب ١٢٣` finds `طلب 123`).

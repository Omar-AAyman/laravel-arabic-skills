# Writing Arabic UI text

Product text is read in a glance. It should be short, clear, consistent and correct. These rules cover the problems that show up most in Arabic apps built by translating English strings.

## Register

- Use Modern Standard Arabic (فصحى) that reads naturally, not literary or legal Arabic. Short words, short sentences.
- Use a dialect (Egyptian, Saudi/Gulf) only when the brand decided so for marketing surfaces. Never mix dialect and فصحى in the same screen.

## Gender-neutral by default

Arabic verbs and pronouns carry gender. Unless the product knows the user's gender and the client wants gendered text, write so that nobody is addressed as male or female:

| Instead of | Write |
| --- | --- |
| `أدخل كلمة المرور` (to a man) | `إدخال كلمة المرور` as a label, `يُرجى إدخال كلمة المرور` as an instruction |
| `هل أنت متأكد؟` | `تأكيد الحذف؟` or a statement: `سيُحذف هذا السجل نهائيًا.` |
| `مرحبًا بك` | `مرحبًا` or `أهلًا بكم` |
| `لقد قمت بحفظ التغييرات` | `حُفظت التغييرات` or `تم حفظ التغييرات` |

Buttons and menu items work best as verbal nouns: `حفظ`، `إلغاء`، `إضافة طلب`، `تصدير`، `تسجيل الخروج`.

## Avoid patterns translated from English

| English habit | Translated badly | Better |
| --- | --- | --- |
| "Click to add" | `قم بالنقر للإضافة` | `إضافة` |
| "Your account" | `الحساب الخاص بك` | `حسابك` |
| "Created by Ahmed" | `تم إنشاؤه من قبل أحمد` | `أنشأه أحمد` |
| "Is being processed" | `يتم معالجة الطلب` | `جارٍ تنفيذ الطلب` |
| "Please note that…" | `يرجى ملاحظة أنه…` | Drop it; state the fact |
| "Successfully deleted" | `تم الحذف بنجاح` | `حُذف السجل` (success is implied) |

## Consistency

- One term per concept across the whole app, the emails and the docs. Keep a glossary (`lang/ar/glossary.md` or a sheet): e.g. order → `طلب`, invoice → `فاتورة`, customer → `عميل`, settings → `الإعدادات`, dashboard → `لوحة التحكم`.
- Same action, same verb: if one screen says `حذف`, another must not say `إزالة` for the same thing.

## Punctuation and numbers

- Arabic comma `،`, semicolon `؛` and question mark `؟`. No space before them, one space after.
- Do not end buttons, labels or menu items with a full stop. Do end full-sentence messages with one.
- Write numbers with digits, not words, in UI text. Keep the digit style (١٢٣ or 123) consistent across the product.

## Error messages

Say what happened and what to do, without blame:

- `تعذّر حفظ الملف. يُرجى المحاولة مرة أخرى.` rather than `حدث خطأ!`
- `البريد الإلكتروني مسجّل بالفعل.` rather than `هذا البريد مستخدم من قبل مستخدم آخر.`

## Review checklist

1. No gendered address unless intended.
2. No `قم بـ`، `الخاص بك`، `من قبل` in a passive sentence, or a `يتم` that could be a direct verb.
3. Glossary terms used everywhere.
4. Arabic punctuation, no stray English punctuation.
5. Labels fit the layout in both languages (Arabic is often shorter; German-length English buttons are not the issue, but long Arabic legal text in a narrow column is).

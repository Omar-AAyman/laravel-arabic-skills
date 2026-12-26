# Filament in Arabic

## Locale per user

Add a middleware to the panel, after `StartSession`, that sets the locale from the signed-in user, then the session:

```php
// app/Providers/Filament/AdminPanelProvider.php
->middleware([
    // ...the default middleware, including StartSession and AuthenticateSession
    \App\Http\Middleware\SetLocale::class,
])
```

Filament reads the panel direction from its translation files, so once the locale is `ar` the sidebar, tables, modals and forms flip to RTL with no extra CSS.

## Language switcher

Either a ready plugin (for example `bezhansalleh/filament-language-switch`) or a user-menu item:

```php
->userMenuItems([
    Action::make('locale') // Filament\Actions\Action; on Filament 3 use Filament\Navigation\MenuItem::make()
        ->label(fn (): string => app()->getLocale() === 'ar' ? 'English' : 'العربية')
        ->icon('heroicon-o-language')
        ->url(fn (): string => route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar')),
])
```

The `locale.switch` route stores the choice on the user (and the session for guests) and redirects back.

## Labels

Filament guesses labels from attribute names in English. In an Arabic panel every guessed label leaks English, so set them explicitly:

```php
public static function getModelLabel(): string
{
    return __('orders.model.singular');   // طلب
}

public static function getPluralModelLabel(): string
{
    return __('orders.model.plural');     // الطلبات
}

TextInput::make('total')->label(__('orders.fields.total'));
TextColumn::make('created_at')->label(__('common.created_at'))->since();
```

For enums used in selects, badges and filters, implement `Filament\Support\Contracts\HasLabel` and return `__()` from `getLabel()`.

Tip: instead of calling `->label()` on hundreds of fields, configure all components once in a service provider:

```php
Field::configureUsing(fn (Field $field) => $field->translateLabel());
Column::configureUsing(fn (Column $column) => $column->translateLabel());
```

`translateLabel()` passes the guessed label through `__()`, so `lang/ar.json` entries such as `"Total": "الإجمالي"` translate them.

## Fonts

`->font('IBM Plex Sans Arabic')` loads the font from Bunny Fonts by default. Other good choices: Cairo, Tajawal, Noto Sans Arabic, Almarai. Check that the font also has Latin glyphs you like, because English values appear in Arabic tables.

## Common glitches

| Symptom | Cause | Fix |
| --- | --- | --- |
| Some icons point the wrong way | Custom Blade views or icons using physical `left`/`right` | Logical utilities (`ms-`, `start-`) and `rtl:rotate-180` on directional icons |
| Custom widget or page is still LTR | Custom CSS with `left`, `margin-left`, `text-align: left` | Replace with logical properties |
| Numbers or IDs reorder inside a cell | Mixed Latin and Arabic text | Format the column with `->formatStateUsing(fn ($state) => new HtmlString('<bdi>'.e($state).'</bdi>'))` or keep IDs in their own column |
| Charts read right to left in time | Chart.js does not flip axes automatically | Leave the time axis left-to-right (that is the convention); only translate labels |
| Notifications in English | Sent from a queued job without a locale | Pass the user's locale to the notification (`->locale()` or `HasLocalePreference`) |

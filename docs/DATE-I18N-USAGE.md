# Localization and Date Handling

## Supported Languages

MediDesk supports English and Persian interfaces.

- English: LTR
- Persian: RTL
- English dates: Gregorian calendar
- Persian dates: Persian calendar

## Language Settings

The default application locale is configured through `APP_LOCALE` in the `.env` file.

User-facing text should use Laravel translation functions:

```php
__('ui.key')
```

New translation keys should be added to both translation files:

- `resources/lang/en/ui.php`
- `resources/lang/fa/ui.php`

## Date Handling

Dates are stored in the database using Gregorian date values.

The interface formats dates according to the active application locale:

- English uses the Gregorian calendar.
- Persian uses the Persian calendar for display.

Date values exchanged through APIs should use Gregorian ISO-8601 formats.

Examples:

- Date: `2026-12-30`
- Timestamp: `2026-12-30T10:30:00Z`

Calendar conversion should be handled at the presentation layer. Database values should remain Gregorian.

## Interface Direction

The document direction follows the active application locale.

- English interfaces use LTR direction.
- Persian interfaces use RTL direction.

Use CSS logical properties where possible to support both RTL and LTR layouts.

Examples:

- `ms-*` and `me-*`
- `ps-*` and `pe-*`
- `start-*` and `end-*`

Avoid hard-coded left and right positioning when a logical CSS property is available.
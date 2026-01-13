# Multi-Currency Notes

This CRM supports project-level currencies with a user-controlled reporting currency.

## Behavior
- Each project stores its own currency (CAD or USD). Stored amounts are never modified.
- Reporting currency is a user preference (CAD or USD). Switching it updates all monetary displays.
- Display values are converted on-the-fly per item and then aggregated in reporting currency.
- If a value is converted, a circular arrows icon appears with a tooltip showing the original amount and rate.

## Exchange Rates
- Rates are entered manually in Settings.
- Two rates are stored: USD → CAD and CAD → USD.
- Rates are used only for display and reporting conversions; they do not alter stored data.

## Data Safety
- Existing monetary values remain unchanged.
- Projects without a currency default to CAD after migration.
- No data is reseeded, truncated, or overwritten during migration.

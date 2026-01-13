# Project Enhancements Notes

## Estimated Hours & Hourly Rate
- `projects.estimated_hours` and `projects.hourly_rate` are optional inputs.
- The UI shows a computed **Estimated Value** = hours × rate for reference only.
- These values do **not** change budgets, outstanding balance, or any financial totals.

## Project Notes Feed
- New notes live in `project_notes` with soft deletes.
- Notes are shown newest-first with pagination on the project details page.
- Add/edit/delete actions are limited to accessible projects.

## Legacy Notes Import
- Existing `projects.notes` data is not removed or modified.
- A one-time migration creates a `project_notes` entry per project with legacy notes
  prefixed with `Imported legacy notes:`.
- The legacy textarea is marked read-only in the project edit form.

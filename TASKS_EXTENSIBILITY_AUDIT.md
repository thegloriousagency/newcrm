# Tasks Extensibility Audit

## Risk Areas and Duplication
- **Task list filtering and sorting** duplicated in Livewire `app/Livewire/Tasks/TasksList.php` and partially in API `app/Http/Controllers/Api/V1/TaskController.php` (view-specific filters, overdue/date range, nulls-last sorting).
- **Project access logic** duplicated in:
  - `app/Livewire/Tasks/TasksList.php`
  - `app/Livewire/Tasks/TaskForm.php`
  - `app/Livewire/Tasks/QuickAddTask.php`
  - `app/Livewire/Tasks/ByProject.php`
  - `app/Http/Requests/Task/StoreTaskRequest.php`
  - `app/Http/Requests/Task/UpdateTaskRequest.php`
- **Status transitions** implemented ad-hoc in Livewire (`completeTask`, `reopenTask`) and API quick actions.
- **Performance risks**
  - Nulls-last ordering and priority ordering scattered across methods.
  - Bulk operations previously loaded full collections for all IDs.
  - Project counts/tab labels computed per page load; acceptable but needs consistent scoping.

## Refactor Plan (Minimal)
1) Extract shared task list query builder (single source of truth for list queries).
2) Add `Project::accessibleTo(User)` scope and reuse everywhere projects are referenced.
3) Add `TaskService` for status transitions and bulk operations.
4) Add focused tests for scoping, overdue/date range rules, project access, and bulk security.
5) Document how to extend filters and transitions.

## Meta Column Decision
- **No meta column added** in this pass to avoid schema changes without immediate use. Reserved for future Phase 8+.

## Manual Verification Checklist
- Inbox: add task, complete, delete; filters do not override view rules.
- Today: due today and in-progress tasks show; overdue highlight visible.
- All Tasks: filters, date range, overdue toggle, sorting, query string persistence.
- Bulk actions: select page, apply action, selection resets.
- Project view: project tasks list and quick add with project prefilled.
- Completed: reopen works and resets completed_at.


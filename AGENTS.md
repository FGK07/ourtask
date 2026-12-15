# OurTask Engineering & Coding Standards (Laravel 13 + PHP 8.5)

Follow these architectural rules strictly for every file generated or modified in this repository.

## 1. Runtime & Framework Standards
- Target **PHP 8.5** and **Laravel 13.x**.
- Use strict typing (`declare(strict_types=1);`) at the top of every PHP file.
- Leverage modern PHP 8.5 / Laravel 13 features cleanly: typed properties, readonly DTOs, `#[ScopedBy]` attributes, Enums (`app/Enums/`), and constructor property promotion.
- Never write raw SQL unless strictly necessary for performance; use Eloquent with eager loading (`with()`) to prevent N+1 queries.

## 2. Clean Controller Rule (Thin Controllers)
- Controllers (`app/Http/Controllers/`) must remain strictly thin and act only as HTTP orchestrators:
  1. Receive validated data via a dedicated **FormRequest**.
  2. Authorize access via **Laravel Policy** (`$this->authorize(...)`).
  3. Delegate business logic and database transactions to a **Service** class.
  4. Return a Blade view, redirect with flash message, or JSON response.
- **Forbidden in Controllers:** Inline `$request->validate(...)`, complex Eloquent query builders, `DB::transaction()` blocks, or business rule calculations (such as streak math or Freemium quota checks).

## 3. Form Request Validation (`app/Http/Requests/`)
- Every `POST`, `PUT`, `PATCH`, and complex `GET` filter request must have its own dedicated `FormRequest` class (e.g., `StoreTaskRequest`, `UpdateHabitRequest`, `GenerateAiDraftRequest`).
- Ownership validation for foreign keys (`project_id`, `parent_task_id`) must be enforced inside `rules()` using `Rule::exists(...)->where('user_id', $this->user()->id)`.
- Use `authorize(): bool` in FormRequests appropriately and return localized validation messages (`__('...')`).

## 4. Service Layer Architecture (`app/Services/`)
- Encapsulate all domain and business logic inside dedicated Service classes:
  - `TaskService` & `TaskViewService` (Inbox, Today, Upcoming, All Tasks, 1-level subtask enforcement, project deletion unassignment).
  - `ProjectService` (CRUD, archive/unarchive, safe delete).
  - `HabitService` & `HabitStreakService` (Free tier 3-active-habit limit inside `DB::transaction`, schedule-aware streak calculation, check-in idempotency).
  - `AiGatewayService` & `AiQuotaService` (Gemini Free API adapter, `ai_action_drafts` staging, explicit user confirmation apply, quota deduction only on successful provider response).
- Multi-table writes or quota/limit-sensitive writes must be wrapped in `DB::transaction()`.

## 5. Multi-Layer Data Isolation (Security)
- Every user-owned model (`Project`, `Task`, `Habit`, `HabitSchedule`, `HabitLog`, `AiUsage`, `AiActionDraft`) must use the `BelongsToUser` trait with a Global Scope filtering `user_id = Auth::id()`.
- Every resource mutation/view must also be protected by a corresponding Policy (`TaskPolicy`, `ProjectPolicy`, `HabitPolicy`, `AiActionDraftPolicy`).
- Never trust client-supplied `plan`, `user_id`, or quota values.

## 6. Frontend (Blade + Alpine.js + Tailwind CSS)
- Support bilingual UI (`id` and `en`) using Laravel translation helpers (`__('...')`)—never hardcode user-facing Indonesian or English strings in Blade templates.
- Support `light`, `dark`, and `system` themes using Tailwind `dark:` classes and brand tokens (`#7655D9` primary, `#25B987` accent).

## 7. Automated Testing (Pest)
- Every new feature or service rule must include Pest feature/unit tests in `tests/Feature/` and `tests/Unit/`.
- Mock external HTTP / Gemini AI calls (`Http::fake()` or SDK fake); never hit real external APIs in tests.
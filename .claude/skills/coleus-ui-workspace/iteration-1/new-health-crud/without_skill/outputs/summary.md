# Supplements tracking (health package) — baseline run without skill

## What changed
Backend (`packages/health`):
- Migration `database/migrations/2026_11_07_120519_create_supplements_table.php` → `health_supplements` (`name`, `dose` double, `unit` string, `taken_at` timestamp, timestamps, soft deletes). Ownership goes through the `model_has_users` pivot (via `HasUser`), the same as weights, so the table has no `user_id`.
- `Enums/DoseUnit` (`mg`, `g`, `IU`, `ml`), implements `HasLabel`.
- `Models/Supplement` (`HasUser`, `SoftDeletes`, `UserScope`; casts: dose float, unit enum, `taken_at` `TimezoneCast`).
- `SupplementFactory` (realistic name/dose/unit triples).
- `Data/SupplementData`, `Http/Requests/SupplementRequest`, `Http/Resources/SupplementResource`.
- `Services/SupplementService`: overrides `defaultQuery()` to sort newest `taken_at` first, and adds `default()`, which prefills the create form from the last entry (`replicate()`, so no id leaks) or uses mg, with `taken_at` set to now in the user's timezone.
- `Health::supplement()`, `SupplementController` (index/create/store/edit/update/destroy), route `Route::resource('supplements', ...)->except('show')`.
- One line in `HealthFreshCommand --seed`: 90 supplements.

Frontend: `resources/js/components/supplements/*` (supplement.ts, Form, Create, Edit, CreateCard, EditCard, Table, TableActions, TableCard) and `resources/js/pages/supplements/{Index,Create,Edit}.vue`. These copy the weights pattern: provide/inject, FormKit + `@formkit/inertia`, support Header/Pagination/MetaInformation/Edit/DeleteAction, toasts. In `Aside.vue` I added a top-level "Supplements" entry with the `i-lucide-pill` icon.

Tests: `tests/Feature/SupplementTest.php` covers index, create, store (checks the persisted values and the redirect), required fields, unknown unit, a dose of zero, edit, update (checks the values), soft delete, and that another user's supplement returns 404.

Docs: the package `CLAUDE.md` (migration table, model, enum, factory) and `README.md`.

## Decisions
- The column is named `taken_at` rather than the siblings' `date`, because it says what the time means.
- The enum is named `DoseUnit` with PascalCase cases. The root CLAUDE.md style says no `Enum` suffix and PascalCase cases, even though the older health enums (`WeightEnum::KG`) use the old style.
- The unit select has no "-- Select One --" null option (`EnumResource::collection`, not `collectionWithNull`), because the unit is required.
- Dose must be `gt:0`; decimals are allowed (`step="any"`).
- Update returns `back()` (the toothpaste/oral-care pattern); destroy redirects to the index.
- There's no authorization, following the repo's current state; ownership comes from `UserScope`.

## Not done / unsure
- I couldn't run tests, Pint, a vite build or vendor:publish, because there's no vendor or node_modules in the worktree. I only checked the PHP files with `php -l`.
- I didn't run the migration.
- `@/types` (`OptionCollection`) is imported the same way the weights code does it. It resolves from the root `resources/js/types`.
- I copied the weights UI as-is and didn't consult the coleus-ui skill, as instructed.

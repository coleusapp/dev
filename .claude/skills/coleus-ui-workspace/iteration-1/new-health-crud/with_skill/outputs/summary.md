# Supplements CRUD (health) — summary

## Changed
Backend (packages/health): migration 2026_11_07_120526_create_supplements_table.php (hand-written; health_supplements: name, dose double, unit string, taken_at timestamp, timestamps, softDeletes; ownership via HasUser/model_has_users like other health models), Enums/DoseUnit (Milligram=mg, Gram=g, InternationalUnit=IU, Milliliter=ml; HasLabel), Models/Supplement (HasUser, SoftDeletes, UserScope; casts dose float, unit DoseUnit, taken_at TimezoneCast), Data/SupplementData, Services/SupplementService (defaultQuery newest taken_at first; default() = unsaved model with mg + now in user timezone), Http/Requests/SupplementRequest (array rules, dose gt:0, Rule::enum), Http/Resources/SupplementResource (null-safe; taken_at as Y-m-d\TH:i + taken_at_for_humans), Http/Controllers/SupplementController (CRUD only, return types, ::make/::collection, dose_units via EnumResource::collectionWithNull; store/update -> edit, destroy -> index), Health::supplement(), Route::resource('supplements')->except('show'), SupplementFactory (14 real supplements with matching unit/doses), tests/Feature/SupplementTest.php (index/create/store/edit/update/delete, invalid unit + zero dose rejected, foreign supplement 404).

Frontend: pages/supplements/{Index,Create,Edit}.vue in HealthLayout with provide(); components/supplements/{supplement.ts,TableCard,Table,TableActions,CreateCard,EditCard,Create,Edit,Form}.vue mirroring health weights/muscleGroups per the coleus-ui skill (support card Header, New button, MetaInformation+Pagination footer, "All Supplements" ghost back button, FormKit useForm + success/error toasts, support Edit/DeleteAction). Local OptionCollection type instead of the non-existent '@/types'.

Sidebar: "Supplements" added to the Health children in packages/support/resources/js/layouts/AppLayout.vue (the menu actually rendered) and mirrored in health's unmounted components/Aside.vue (icon i-lucide-pill). packages/health/CLAUDE.md updated.

## Decisions
- Enum named DoseUnit (no Enum suffix, PascalCase cases) per root CLAUDE.md, diverging from health's WeightEnum style.
- IU stored as "IU" exactly as requested.
- List ordered by taken_at desc (a log), plain (non-sortable) headers since sorting is server-side.
- Create form defaults to mg + now, not a copy of the last entry.
- Not added to health:fresh --seed (that command relies on the abandoned published-migrations flow).

## Unsure / not done
- Tests and type-check not run: no vendor/node_modules in the worktree. Pint run via main checkout binary (only reordered imports in SupplementResource).
- No vite build / vendor:publish / migrate. AppLayout is in support, so all package bundles need rebuilding for the sidebar link.

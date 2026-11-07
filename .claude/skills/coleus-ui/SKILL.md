---
name: coleus-ui
description: The Coleus house UI for every package's Vue/Inertia pages, modelled on the health package. Use this whenever you build, rebuild, restyle or review a page or component in any package under packages/ (calendar, frame, health, music, notes, users, or a new one) — list/index pages, create and edit forms, tables, settings pages, delete or other confirmation flows, toasts, empty states — and whenever the user says a package's UI "looks different", "doesn't match", should be "consistent" or "like the other apps", even if they never say "UI standard". Also use it before adding any new resource page or CRUD screen, so the Vue files, props and controller shape match what already exists.
---

# Coleus UI

Every Coleus app is its own Inertia bundle, but the user wants them to feel like one product. The **health package is the reference**: when this skill and health disagree, health's majority pattern wins, and when health is inconsistent with itself, this skill says which side to take.

The point of the standard is that someone moving between apps never notices a seam: the same card, the same header, the same "New" button, the same table, the same form and the same toasts. So prefer reusing the support components and copying health's file shapes over designing something that merely looks similar.

## Before you write anything

1. Read the package's existing layout (`resources/js/layouts/<Package>Layout.vue`) and one complete health resource, e.g. `packages/health/resources/js/components/muscleGroups/*` with `pages/muscleGroups/*`. Mirror them file for file.
2. Read `references/crud-anatomy.md` for the exact shape of every file in a resource (Vue and PHP), and `references/support-components.md` for what already exists in `@coleus/support` — reuse it rather than rebuilding it.
3. If the package has no `formkit.config.ts`, FormKit dependencies or `<Package>Layout.vue` yet, add them first, copying health (see "Package setup" in `references/crud-anatomy.md`).

## The page anatomy, in short

```
<Package>Layout            (wraps AppLayout, sets the navbar title, constrains width)
└── UiCard                 (one card per concern)
    ├── #header  → card/Header title="…"  + action buttons on the right
    ├── body     → UiTable  |  FormKit form via support form/Form.vue
    └── #footer  → MetaInformation + Pagination   (lists only)
```

Each resource is split into small files with fixed names, so any agent can find the piece it needs:

| File | Role |
|---|---|
| `pages/<resources>/Index.vue`, `Create.vue`, `Edit.vue` | Thin: take props, `provide()` them, render the layout + one card |
| `components/<resources>/TableCard.vue` | List card: header "Plural Name" + New button, table, pagination footer |
| `components/<resources>/Table.vue` | `UiTable` with `TableColumn<XData>[]` and an `actions` column |
| `components/<resources>/TableActions.vue` | Row actions: special buttons, then support `EditAction` + `DeleteAction` |
| `components/<resources>/CreateCard.vue`, `EditCard.vue` | Form card: header "New X" / "Update X" + "All Xs" back button |
| `components/<resources>/Create.vue`, `Edit.vue` | `@formkit/inertia` `useForm` + submit with toasts, renders support `Form.vue` |
| `components/<resources>/Form.vue` | The FormKit fields only, shared by create and edit |
| `components/<resources>/<resource>.ts` | Types (`XData`, `XResource`, `XRequest`, `XCollection`) and injection keys |

Folder names are camelCase plural (`muscleGroups`, `oralCares`); the `.ts` file is camelCase singular (`muscleGroup.ts`).

## Rules that apply to every page

These hold for CRUD pages and for custom screens alike (a notes editor, a calendar, a kiosk settings page). A custom screen may lay out its body however it needs, but it still lives inside the package layout, inside `UiCard`s with the support card header, and uses the same buttons, toasts and confirmations.

**Layout and width.** Every page renders inside its package layout, never `AppLayout` directly — the layout is what makes the navbar title and content width identical across the package. Health's layout passes the package's name ("Health") as `AppLayout`'s `title` and wraps content in `w-full 2xl:max-w-5xl` (left-aligned, not centred). Pages don't add their own `<Head>` or a second title; the card header names the page.

**Cards.** Content goes in `UiCard`s. One card per concern: the list, the form, a secondary group of actions. When a page needs more than one card, stack them in the layout with `class="flex flex-col gap-2"` (health's weights index does this with a chart card above the table card).

**Card header.** Always `@coleus/support/components/card/Header.vue` in the card's `#header` slot, never a hand-written heading — it renders the small bold uppercase title on the left and the slot's buttons on the right. Titles are Title Case: the plural resource name on a list ("Muscle Groups"), "New X" on create, "Update X" on edit, a plain noun phrase on other cards ("General Settings", "Weights Trend").

**Buttons.**
- Create: `<Link :href="route('<pkg>.<resources>.create')"><UiButton icon="lucide-plus">New</UiButton></Link>` in the list card header. The label is just "New".
- Back to the list: `<Link :href="route('<pkg>.<resources>.index')"><UiButton trailing-icon="i-lucide-arrow-right" variant="ghost">All Xs</UiButton></Link>` in the create/edit card header. Not a text link, not a chevron on the left.
- Row actions: support `EditAction` / `DeleteAction` (ghost icon buttons with tooltips), right-aligned in the table's `actions` column. Any other per-record action is a special button (next section).

**Special buttons.** A special button is a per-record action other than edit and delete, specific to one resource, e.g. frame's "Fetch now" and "Regenerate URL", or a "Duplicate".
- **Where:** in the record's table row, inside `TableActions.vue`, before `EditAction`/`DeleteAction`. Not on the edit page, and not in a separate actions card. The user moved frame's fetch and regenerate from edit-page cards into the row.
- **Look:** a ghost neutral `UiButton` with an icon and a visible label: `<UiButton icon="i-lucide-download" label="Fetch now" variant="ghost" color="neutral" @click="fetchNow" />`. The label is required and there is no tooltip. Edit and delete stay icon-only because everyone knows a pencil and a bin; a special button's icon means nothing without its words. Labels are short sentence-case verb phrases ("Fetch now", "Regenerate URL", "Duplicate").
- **Behaviour:** the click makes an Inertia `router.post(...)` visit with `onSuccessToast`/`onErrorToast` spread in, and a custom title when the generic one would mislead ("Fetching new artworks"). If the action is irreversible or breaks something, it opens a `ConfirmModal` placed inside `TableActions` first. On the server, an action that should leave the user on the list redirects `back()`. One whose result must be seen elsewhere redirects there; frame's regenerate goes to the edit page, the only place the new one-time URL shows.
- **Count:** keep a row to two or three special buttons. More than that means the resource needs its own page or a menu; ask the user.
- Submit: the support `Form.vue` renders a "Save" button; don't add another.

**Tables.** `UiTable` with typed `TableColumn<XData>[]`. Plain columns use `accessorKey` + `header`; formatted cells use `cell: ({ row }) => …`; sortable headers use support `table/Header` via `h(Header, { column, label })`; status-like values use support `BadgeColumn`; an on/off value the user can flip from the list (is active, enabled) uses support `SwitchColumn` (`h(SwitchColumn, { active, href: route('<pkg>.<resources>.update', …), payload: (value) => ({ ...updateRequest(row.original), is_active: value }) })`). It `PUT`s the record's full update request with the flipped value to the normal `update` route, so there's no extra endpoint; the user prefers this to a dedicated activate/deactivate controller. `update` therefore redirects `back()`, which keeps the list on the list and the edit form on the edit page. The column header is the field's label ("Active"); the last column is `{ id: 'actions', cell: ({ row }) => h(TableActions, { xId: row.original.id }) }`. Paginate on the server and show `MetaInformation` + `Pagination` in the card footer — don't paginate client-side with `UiTable`'s `:pagination`. Rely on `UiTable`'s built-in empty state; don't add a separate `UiEmpty` block.

**Forms.** FormKit, always through support `components/form/Form.vue` with `useForm` from `@formkit/inertia` (not Inertia's `useForm`, not Nuxt UI `UiForm`/`UiFormField`/`UiInput`). Fields live in the resource's `Form.vue` as `<FormKit type="…" name="…" label="…" validation="…" />`, with option lists from injected props (`:options="units?.data"`). An on/off field (is active, enabled, …) is `<FormKit type="switch" name="is_active" label="Active" />`, the Nuxt UI `UiSwitch` wrapped as a FormKit input by support (`components/form/SwitchInput.vue`, registered as `inputs` in support's `formkit.config.ts`). Don't use a checkbox or FormKit's own `toggle` for it. A package's `formkit.config.ts` must pass `inputs` from support for `type="switch"` to exist. Fields stack one per row by default, switches included. Put fields side by side (`grid grid-cols-2 gap-4` or `flex items-end gap-2`) only when they form one value, like a number and its unit. Never pair unrelated fields just to fill the width. Validation errors come back from Laravel through the FormKit Inertia plugin — don't hand-map `form.errors`.

**Feedback.** Every write shows a toast from `@coleus/support/lib/inertia`: spread `...onSuccessToast(ToastType.STORE_SUCCESS | UPDATE_SUCCESS)` and `...onErrorToast(ToastType.ERROR)` into the visit options. Pass a custom title as the second argument only when the generic one would mislead (e.g. "Fetching new artworks"). No inline "Saved" text.

**Destructive or irreversible actions.** A row delete uses `DeleteAction` (it toasts on success). Any other action that destroys data or breaks something (regenerate a token, empty a trash, delete from an edit page) asks first with support `components/ui/modal/ConfirmModal.vue` (`v-model:open`, `title`, `description`, `confirm-label`, `@confirm`); never build a bespoke `UiModal` for this. Per-record actions belong in the table row as special buttons. Only an action that has no row to live on (a page-level action, or one the user asks to keep on the edit page) goes in its own `UiCard` below the form, with a card header and one row per action: text on the left, an outline or error-coloured `UiButton` on the right.

**Navigation.** The sidebar every app shows is the `links` list in support's `layouts/AppLayout.vue`; a new page gets its link there (as a child of its package's entry, with `open: route().current('<pkg>.*')` on the parent). Health's own `components/Aside.vue` isn't rendered by any page, so a link added only there never appears. Because it's in support, every package's bundle needs a rebuild before the link shows.

**Icons.** Lucide, via `i-lucide-*` (health also writes `lucide-plus` on the New button; keep that as is when copying).

## Data the pages receive

Pages get API resources, never raw arrays or `->only()` maps, so every prop arrives as `{ data: … }` and the TS types are `Resource<T>` / `Collection<T>` from `@coleus/support/types/resource`:

- List page: one prop `collection` = `XResource::collection(<Service>->index())` — the base `Service::index()` paginates, which is what feeds `MetaInformation`/`Pagination`.
- Create page: `resource` = `XResource::make(<Service>->default())`, plus option props. `default()` is not on the base `Service`; each service that needs one defines it (health's `WeightService::default()` returns an unsaved model with sensible values), so the create form starts filled in. Without one, `XResource::make(new X)` with null-safe resource fields works too.
- Edit page: `resource` = `XResource::make($model)`, plus the same option props.
- Option props are snake_case plurals (`weight_units`, `muscle_groups`) built with `EnumResource::collectionWithNull(...)` or the service's `options()` (`CanBeOption`), and arrive as `{ data: { label, value }[] }`.
- `store` redirects to the new record's edit page; `update` redirects back to the edit page; `destroy` redirects to the index.

The page `provide()`s each prop under an `InjectionKey` declared in `<resource>.ts`; cards and forms `inject()` them. That is why the page files stay three or four lines of template.

## When health is inconsistent

Health has a few leftovers. Take this side:

- Use `TableCard.vue` (card header + pagination footer); ignore the older `Card.vue` files that write the header as bare text.
- Use server pagination in the footer; ignore `UiTable :pagination="{ pageIndex: 0, pageSize: 15 }"`.
- Title-case card titles ("Weights"), even though `Header` uppercases them anyway and a couple of health files write "weights".
- Health's form components import `OptionCollection` from `@/types`, a module that doesn't exist (it only works because types are erased at build). Don't copy that import; declare the option type in the resource's `.ts` file: `export type OptionCollection = { data: { label: string; value: string | number | null }[] };`.
- Health's controllers lack return types and use `new XResource(...)`; follow the project's CLAUDE.md instead (`: Response` / `: RedirectResponse`, `XResource::make(...)`).

## Checking your work

Before you finish, compare the result with the matching health files side by side:

- Every page is inside `<Package>Layout`; no page imports `AppLayout` directly.
- Every card header is support `card/Header`; every list has New in the header and pagination in the footer; every form card has the "All Xs" ghost button.
- No Nuxt UI form inputs, no Inertia `useForm`, no hand-written `<ul>` lists or modals where a support component exists.
- Every write has a success and an error toast; every destructive non-row action goes through `ConfirmModal`.
- Per-record actions other than edit and delete are special buttons in the row: labelled (icon + text, no tooltip), before Edit and Delete, confirmed when irreversible. None are left on the edit page.
- Props are API resources (`collection`, `resource`, snake_case option lists).
- After a frontend change, rebuild and publish the package's assets (`cd packages/<name> && npx vite build`, then `php artisan vendor:publish --tag=<name>-assets --force`).

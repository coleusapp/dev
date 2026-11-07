# Rebuild frame UI to match the other apps (baseline, no skill)

## What changed

The frame package's hand-rolled `Index.vue` and `Edit.vue` (with raw props, Nuxt UI form fields and `useForm` from Inertia) now follow the same structure as health and music.

Frontend (`packages/frame/resources/js`):
- `pages/Index.vue` and `pages/Edit.vue` are deleted. The new pages are `pages/frames/Index.vue`, `pages/frames/Create.vue` and `pages/frames/Edit.vue`. Each one is a thin wrapper that provides props and renders cards inside a new `layouts/FrameLayout.vue`, a copy of `HealthLayout`.
- The cards live in `components/frames/`:
  - Index: `TableCard` (Header "Frames" with a New button, footer with `MetaInformation` and `Pagination`), `Table` (Name, Search, Artworks, Active as an `IconColumn`) and `TableActions` (the shared `EditAction` and `DeleteAction`).
  - Create: `CreateCard` and `Create`.
  - Edit: `EditCard` and `Edit`.
  - Both forms use one FormKit `Form.vue`: text name and search, a checkbox group for sources, a number field for the interval, and a toggle for active. They submit through `@formkit/inertia`'s `useForm` and the support `Form` component, with `onSuccessToast` and `onErrorToast`.
  - `frame.ts` holds the types and the injection keys.
- `KioskCard.vue` is new and sits on the edit page under the form. It keeps the frame-specific actions: the one-time kiosk URL alert with a copy button, "Fetch now", and "Regenerate", which asks for confirmation through the shared `ConfirmModal`.
- `app.ts` now registers the FormKit plugin and sets `$toast`, as health and music do. `DeleteAction` needs `$toast`.
- New files `formkit.config.ts` and `formkit.theme.ts` are copied from health. `package.json` gains the `@formkit/icons`, `@formkit/inertia`, `@formkit/pro` and `@formkit/vue` entries, all as `catalog:dep`. Nothing was installed.

Backend:
- New `Http/Resources/FrameResource.php`. `artworks_count` is filled through `whenCounted`.
- New `Http/Resources/ArtworkSourceAsOptionResource.php`, which gives `{label, value}` for each source, following the `*AsOptionResource` pattern.
- `FrameService::list()` (a Collection) is replaced by an `index()` override that paginates with `withCount('artworks')`, like the base `Service::index()`.
- `ArtworkService::sourceOptions()` now returns a resource collection.
- `FrameController` now renders `frames/Index` with `collection`, `frames/Create` with `sources`, and `frames/Edit` with `resource`, `kioskUrl` and `sources`. Routes and redirects are unchanged.
- `tests/Feature/Frame/FrameManagementTest.php` is updated for the new component names and prop shapes (`collection.data`, `resource.data`, `sources.data`).
- `CLAUDE.md` has a new note in the Frame Package section.

## Decisions
- **Pages moved into `frames/`**, like health's `toothpastes/Index`, even though frame has only one resource.
- **There is now a separate Create page.** Before, create and edit were one shared `Edit.vue` with `frame: null`.
- **Delete moved off the edit page.** It is now the table row's `DeleteAction`, the way every other app works. That action has no confirmation step, also like the other apps. The old edit page asked before deleting, so that confirmation is gone.
- **No Aside or sidebar**, because frame has one resource. `FrameLayout` mirrors `HealthLayout`.
- **No `<Head>` title.** The health and music pages don't set one either.
- **`kioskUrl` and the frame are passed as props to `KioskCard`, not injected.** After a regenerate, the page props change, and a value provided once would go stale.
- **The index is paginated now** (15 per page by default), so it gets the shared pagination footer.

## Unsure / not done
- No tests were run, and Pint was not run. The worktree has no `vendor`, and the main repo's vendor autoloads the main repo's package paths. Only `php -l` was run on the changed PHP files.
- There was no vite build and no `vendor:publish`, so `resources/dist` is stale until someone rebuilds and publishes the frame assets.
- Server errors such as `sources.1` (an unknown or repeated source) may not attach to a FormKit field. Client-side `required` validation and server-provided options make this unlikely to happen.
- I couldn't check the `number="integer"` FormKit prop or the `toggle` Pro input in a browser. `toggle` is in the shared `proPlugin`.

# Rebuild frame UI (with coleus-ui skill)

## What changed

Frontend (`packages/frame/resources/js`)
- Package setup copied from health: FormKit deps in `package.json` (`@formkit/auto-animate|icons|inertia|pro|vue`, `catalog:dep`), `formkit.config.ts` (identical to health's), `app.ts` registers the FormKit plugin and sets `$toast` (support `DeleteAction` needs it).
- New `layouts/FrameLayout.vue` (title "Frame", `w-full 2xl:max-w-5xl`).
- The old `pages/Index.vue` and `pages/Edit.vue` (hand-made `<ul>` list, Nuxt UI form, Inertia `useForm`, bespoke `UiModal`, "Saved" text, chevron back link, `<Head>`) are replaced by `pages/frames/Index|Create|Edit.vue`. These are thin pages that `provide()` their props.
- `components/frames/`: `frame.ts` (types and injection keys, with a local `OptionCollection`), `TableCard`, `Table` (Name, Artworks, Interval, Status `BadgeColumn`, actions), `TableActions` (support Edit/Delete actions), `CreateCard`/`EditCard` ("New Frame"/"Update Frame" with an "All Frames" ghost button), `Create`/`Edit` (`@formkit/inertia` `useForm` with store/update toasts), `Form.vue` (FormKit fields: name, search, sources checkbox group, interval and active side by side).
- The edit page's extra actions now live in cards below the form: `KioskUrlAlert` (the one-time URL in a warning `UiAlert` above the cards, with a copy button), `KioskCard` ("Fetch Now" with the toast title "Fetching new artworks", and "Regenerate" behind support `ConfirmModal`), and `DangerZoneCard` (delete behind `ConfirmModal`, with a delete toast).

Backend
- New `FrameResource` and `ArtworkSourceResource` (`{label, value}`).
- `FrameController` renders `frames/Index` (`collection` = `FrameResource::collection(Frames::frame()->index())`, paginated), `frames/Create` (`resource` = `FrameResource::make(Frames::frame()->default())`, `sources`) and `frames/Edit` (`resource`, `sources`, `kiosk_url`).
- `FrameService`: `withCount('artworks')` moved into `defaultQuery()`, so the base `index()` paginates with counts. `list()` is removed, and `default()` was added (an unsaved frame with every source checked; interval and active come from the model's `$attributes`).
- `ArtworkService`: `sources()` is now public, and `sourceOptions()` is removed (the resource builds the options).
- `tests/Feature/Frame/FrameManagementTest.php` is updated for the new component names and prop shapes, and asserts the create page's defaults.
- The frame section of `CLAUDE.md` is updated.

## Decisions
- I kept the route names `frame.*` and the URL `/frame`, because AppLayout's sidebar uses `route().current('frame.*')`, and the skill's `pkg.<resources>.*` naming would have meant a route rename beyond the UI task. The update route stays `PUT`, so `Edit.vue` uses `form.put`.
- I renamed the prop `kioskUrl` to `kiosk_url` to match the snake_case prop convention. It stays a plain nullable string prop, not a resource. It is provided as a `toRef`, because regenerating the token redirects to the same Inertia page and a plain `provide` would keep showing the old value.
- The kiosk URL is shown in a `<code>` block instead of a readonly `UiInput`, so the page uses no Nuxt UI form inputs.
- I dropped the outdated index description ("...from the Art Institute of Chicago") and the `UiEmpty` block, and rely on `UiTable`'s empty state instead.
- `is_active` is a single FormKit `checkbox` (a toggle would need FormKit Pro's `toggle` input, which the skill doesn't list as already used).
- I didn't port "Save disabled until dirty", because support `Form.vue` owns the Save button.

## Unsure / not done
- Tests, Pint and the vite build weren't run: the worktree has no `vendor` or `node_modules`, and builds and publishing were out of scope for this run. Only `php -l` passed. Still to do: `pnpm install`, `cd packages/frame && npx vite build`, `php artisan vendor:publish --tag=frame-assets --force`, `vendor/bin/pint --dirty --format agent`, then `php artisan test --compact tests/Feature/Frame/FrameManagementTest.php`.
- `@formkit/pro` needs the shared FormKit Pro key/config from support, the same as health. I didn't verify this.
- Laravel reports bad source entries as `sources.N`. The FormKit Inertia plugin may not attach those to the `sources` field. With server-supplied options this should only happen for tampered input.

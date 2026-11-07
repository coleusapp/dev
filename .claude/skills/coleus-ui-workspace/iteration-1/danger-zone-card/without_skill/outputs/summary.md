# Weight edit page: delete + "duplicate as today"

## Changes
- `packages/health/src/Services/WeightService.php`: `duplicateAsNow(Weight $weight): Weight`, which replicates the stored weight, sets `date` to `now()` (TimezoneCast stores it in UTC) and saves it. `HasUser::save()` attaches the copy to the current user.
- `packages/health/src/Http/Controllers/WeightDuplicateController.php` (new): `store(Weight $weight)` calls the service and redirects to the new weight's edit page. It is a separate controller because the repo allows only CRUD methods on controllers (like the notes `PinController`).
- `packages/health/routes/web.php`: `POST health/weights/{weight}/duplicate`, named `health.weights.duplicate`.
- `packages/health/resources/js/components/weights/EditActions.vue` (new): "Duplicate as today" and "Delete" buttons. Each opens the shared `@coleus/support/components/ui/modal/ConfirmModal.vue`. Duplicate uses a non-destructive (primary) confirm. Delete uses the existing `health.weights.destroy` route. Each action shows a toast through `onSuccessToast`/`onErrorToast`.
- `packages/health/resources/js/components/weights/EditCard.vue`: renders `EditActions` in the card header's `title-suffix` slot.
- `packages/health/tests/Feature/WeightTest.php`: two tests. One checks the duplicate copies weight and unit, is dated now, leaves the original unchanged and redirects to the copy's edit page. The other checks that duplicating another user's weight returns 404 and creates nothing.
- `packages/health/CLAUDE.md`: one line documenting the feature.

## Decisions
- Duplicate copies the **saved** record, not unsaved edits in the form. The confirm dialog says so.
- "Today" means the current date and time (`now()`), matching "dated now" in the task.
- After duplicating, the user lands on the new entry's edit page, like `store` does. After deleting, they go to the weights index (the existing `destroy` behaviour).
- The buttons sit in the card header next to the title, not in a separate "danger zone" card. This keeps the change small and fits the existing header slot.
- No authorization was added. Ownership is enforced by `UserScope` on route binding, as on the other routes.

## Unsure / not verified
- Tests and Pint were **not run**: `vendor`/`node_modules` are missing in the worktree. Vite build and vendor:publish were also skipped, as instructed.
- The 404 test switches `actingAs` to create a weight owned by another user, because ownership is a morph pivot synced on save. I haven't run it.
- The header placement (title-suffix slot) is a guess at what will look best and hasn't been checked in a browser.

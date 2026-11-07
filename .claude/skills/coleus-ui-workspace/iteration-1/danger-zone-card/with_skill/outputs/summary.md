# Weight edit page: delete + duplicate as today

## Changes
- `packages/health/resources/js/components/weights/ActionsCard.vue` (new): a `UiCard` with the support `card/Header` titled "Actions" and two rows (text on the left, outline button on the right):
  - "Duplicate as Today": a neutral outline button that opens support `ConfirmModal` (`:destructive="false"`), then `router.post(route('health.weights.duplicate', …))` with STORE_SUCCESS/ERROR toasts.
  - "Delete Weight": an error outline button that opens `ConfirmModal` (destructive), then `router.delete(route('health.weights.destroy', …))` with DELETE_SUCCESS/ERROR toasts. It reuses the existing `destroy` action, which redirects to the index.
- `packages/health/resources/js/pages/weights/Edit.vue`: the layout now stacks `EditCard` and `ActionsCard` with `class="flex flex-col gap-2"`.
- `packages/health/src/Http/Controllers/DuplicateWeightController.php` (new): `store(Weight): RedirectResponse`, which redirects to the new weight's edit page. It is its own controller because CLAUDE.md allows only CRUD methods on a controller (same pattern as notes' `PinController`).
- `packages/health/routes/web.php`: `POST health/weights/{weight}/duplicate`, named `health.weights.duplicate`.
- `packages/health/src/Services/WeightService.php`: `duplicate(Weight): Weight` replicates the weight (same weight and unit) and sets `date` to now in the user's timezone. Saving goes through `HasUser::save()`, which attaches the current user.
- `packages/health/tests/Feature/WeightTest.php`: two new tests. One checks that duplicating copies weight and unit, dates the copy now, leaves the original alone and redirects to the copy's edit page. The other checks that another user's weight gives a 404 (UserScope).

## Decisions
- I put both actions in one card titled "Actions" rather than "Danger Zone", because duplicating is not destructive.
- After a duplicate, the app goes to the new entry's edit page. This matches `store`'s redirect.
- Toasts use the generic titles ("Successfully created!" / "Successfully deleted!"), since neither is misleading here.
- I left the existing leftovers in the touched files alone: the `@/types` `OptionCollection` import, and the missing return types on `WeightController`. Fixing them is outside this task.

## Not done or unsure
- I couldn't run the tests or Pint: there are no `vendor` or `node_modules` in the worktree. I also didn't run the Vite build or vendor:publish, as the constraints said.
- The tests use `freezeSecond()` so that the stored `date` (second precision) compares equal to `now()`.

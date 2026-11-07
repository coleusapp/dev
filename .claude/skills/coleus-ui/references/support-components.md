# What `@coleus/support` already gives you

Import as `@coleus/support/...` (files under `packages/support/resources/js/`). Nuxt UI components are auto-imported with the `Ui` prefix (`UiCard`, `UiButton`, `UiTable`, …). Before writing a component, check this list and the health package. Something generic that every package could use belongs in support; something specific to one package stays in that package.

## Layout

| Import | Use |
|---|---|
| `layouts/AppLayout.vue` | The dashboard shell (sidebar, search, user/team menus). Props: `title` (navbar title). Only package layouts import it. |
| `layouts/SimpleLayout.vue` | A centred guest page (login and similar). |

## Cards and forms

| Import | Use |
|---|---|
| `components/card/Header.vue` | The card header for every `UiCard`. Prop `title`; default slot = buttons on the right; `#title-suffix` slot = something next to the title (a badge, a count). |
| `components/form/Form.vue` | Wraps a FormKit `type="form"` around your fields with the FormKit Inertia plugin. Props `form` (from `@formkit/inertia` `useForm`) and `submit` (a function returning the visit). Default slot gets `{ value }`; `#actions` slot replaces the "Save" button. |
| `components/form/SwitchInput.vue` | Nuxt UI's `UiSwitch` as a FormKit input, used as `<FormKit type="switch" name="…" label="…" />` for on/off fields. Registered by support's `formkit.config.ts` `inputs`, which the package's `formkit.config.ts` must pass. |

## Tables

| Import | Use |
|---|---|
| `components/table/Header.vue` | A sortable column header: `header: ({ column }) => h(Header, { column, label: 'Date' })`. |
| `components/table/EditAction.vue` | Ghost pencil button with an "Edit" tooltip. Prop `href`. |
| `components/table/DeleteAction.vue` | Ghost red trash button; sends `DELETE` to `href` and toasts "Deleted successfully!". Prop `disabled` shows "Cannot delete, currently in use". |
| `components/table/MetaInformation.vue` | "N records" from a `Meta`. |
| `components/table/Pagination.vue` | `UiPagination` that reloads the page with `?page=`. Prop `meta`. |
| `components/ui/table/columns/BadgeColumn.vue` | A `UiBadge` (`color` default `neutral`, `variant` default `soft`) for status-like cells; the slot is the label. |
| `components/ui/table/columns/SwitchColumn.vue` | A `UiSwitch` cell that flips an on/off value in place. Props `active`, `href` (the record's `update` route) and `payload(active)` (the full update request with the flipped value, because `update` validates every field). It `PUT`s, toasts, and snaps back if the server refuses. |
| `components/ui/table/columns/IconColumn.vue` | A `UiIcon` (`name`, `class`) for boolean-like cells (check / x). |

## Feedback and dialogs

| Import | Use |
|---|---|
| `lib/inertia.ts` | `ToastType` (`STORE_SUCCESS`, `UPDATE_SUCCESS`, `DELETE_SUCCESS`, `ERROR`), `onSuccessToast(type, title?)` and `onErrorToast(type, title?)` to spread into any Inertia visit's options. |
| `components/ui/modal/ConfirmModal.vue` | The confirmation dialog for anything destructive or irreversible. `v-model:open`, `title`, `description`, `confirm-label`, `destructive` (default `true`, red button; `false` for a primary one), `@confirm`. |

## Other

| Import | Use |
|---|---|
| `components/ui/datepicker/Datepicker.vue` | Date picker. |
| `components/Calendar.vue`, `Time.vue`, `Weather.vue` | Dashboard widgets. |
| `components/TeamMenu.vue`, `UserMenu.vue` | Already inside `AppLayout`; don't place them again. |
| `types/resource.ts` | `Resource<T>` (`{ data: T }`), `Collection<T>` (`{ data: T[], meta: Meta }`), `Meta`, `Request<T>` (`T` without `id`). |

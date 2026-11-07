# CRUD anatomy

The complete file set for one resource, using a fictional `Supplement` in a package called `pkg` (route prefix `pkg.supplements.*`). Every file is modelled on a real health file, named after it in each heading; open the real one when in doubt.

Contents: Package setup · `supplement.ts` · Pages · `TableCard.vue` · `Table.vue` · `TableActions.vue` · `CreateCard.vue` / `EditCard.vue` · `Create.vue` / `Edit.vue` · `Form.vue` · Special buttons · Extra cards on the edit page · Backend

## Package setup (once per package)

Copy from health when the package lacks any of these:

- `package.json` dependencies: `@formkit/auto-animate`, `@formkit/icons`, `@formkit/inertia`, `@formkit/pro`, `@formkit/vue` (all `catalog:dep`), then `pnpm install`.
- `formkit.config.ts` at the package root: like `packages/frame/formkit.config.ts` (genesis icons, support's `proPlugin`, support's `inputs` for `type="switch"`, support's `rootClasses`). Health's config predates `inputs`, so copy frame's.
- `resources/js/app.ts`: `import { plugin as formkitPlugin } from '@formkit/vue'`, `import formkitConfig from '../../formkit.config'`, and `.use(formkitPlugin, formkitConfig)` in `setup`.
- `resources/js/layouts/<Package>Layout.vue` (from `HealthLayout.vue`):

```vue
<script setup lang="ts">
import AppLayout from '@coleus/support/layouts/AppLayout.vue';

defineOptions({ inheritAttrs: false });
</script>

<template>
    <AppLayout title="Pkg">
        <div class="w-full 2xl:max-w-5xl" :class="$attrs.class">
            <slot />
        </div>
    </AppLayout>
</template>
```

## `components/supplements/supplement.ts` (from `weights/weight.ts`)

```ts
import { Collection, Request, Resource } from '@coleus/support/types/resource';
import type { InjectionKey } from 'vue';

export type OptionCollection = { data: { label: string; value: string | number | null }[] };

export type SupplementData = {
    id: number;
    name: string;
    dose: number;
    unit: string | null;
    taken_at_for_humans: string;
};

export type SupplementResource = Resource<SupplementData>;
export type SupplementRequest = Request<Omit<SupplementData, 'taken_at_for_humans'>>;
export type SupplementCollection = Collection<SupplementData>;

export const resourceKey = Symbol() as InjectionKey<SupplementResource>;
export const unitsKey = Symbol() as InjectionKey<OptionCollection>;
```

Display-only fields (`*_for_humans`, `*_string`) are omitted from the `Request` type.

## Pages (from `pages/muscleGroups/*`, `pages/weights/Create.vue`)

`pages/supplements/Index.vue`:

```vue
<script setup lang="ts">
import TableCard from '@/components/supplements/TableCard.vue';
import { SupplementCollection } from '@/components/supplements/supplement';
import PkgLayout from '@/layouts/PkgLayout.vue';

defineProps<{
    collection: SupplementCollection;
}>();
</script>

<template>
    <PkgLayout>
        <TableCard :collection="collection" />
    </PkgLayout>
</template>
```

`pages/supplements/Create.vue` (and `Edit.vue`, identical but rendering `EditCard`):

```vue
<script setup lang="ts">
import CreateCard from '@/components/supplements/CreateCard.vue';
import { OptionCollection, SupplementResource, resourceKey, unitsKey } from '@/components/supplements/supplement';
import PkgLayout from '@/layouts/PkgLayout.vue';
import { provide } from 'vue';

const props = defineProps<{
    resource: SupplementResource;
    units: OptionCollection;
}>();

provide(resourceKey, props.resource);
provide(unitsKey, props.units);
</script>

<template>
    <PkgLayout>
        <CreateCard />
    </PkgLayout>
</template>
```

## `TableCard.vue` (from `muscleGroups/TableCard.vue`)

```vue
<script setup lang="ts">
import SupplementTable from '@/components/supplements/Table.vue';
import { SupplementCollection } from '@/components/supplements/supplement';
import Header from '@coleus/support/components/card/Header.vue';
import MetaInformation from '@coleus/support/components/table/MetaInformation.vue';
import Pagination from '@coleus/support/components/table/Pagination.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    collection: SupplementCollection;
}>();
</script>

<template>
    <UiCard>
        <template #header>
            <Header title="Supplements">
                <Link :href="route('pkg.supplements.create')">
                    <UiButton icon="lucide-plus">New</UiButton>
                </Link>
            </Header>
        </template>
        <SupplementTable :collection="collection" />
        <template #footer>
            <div class="flex items-center justify-between">
                <MetaInformation :meta="collection.meta" />
                <Pagination :meta="collection.meta" />
            </div>
        </template>
    </UiCard>
</template>
```

## `Table.vue` (from `muscleGroups/Table.vue`, `weights/Table.vue`)

```vue
<script setup lang="ts">
import TableActions from '@/components/supplements/TableActions.vue';
import type { SupplementCollection, SupplementData } from '@/components/supplements/supplement';
import BadgeColumn from '@coleus/support/components/ui/table/columns/BadgeColumn.vue';
import type { TableColumn } from '@nuxt/ui';
import { h } from 'vue';

defineProps<{
    collection: SupplementCollection;
}>();

const columns: TableColumn<SupplementData>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
    },
    {
        accessorKey: 'dose',
        header: 'Dose',
        cell: ({ row }) => `${row.original.dose} ${row.original.unit}`,
    },
    {
        accessorKey: 'taken_at_for_humans',
        header: 'Taken',
    },
    {
        id: 'actions',
        cell: ({ row }) => h(TableActions, { supplementId: row.original.id }),
    },
];
</script>

<template>
    <UiTable :data="collection?.data" :columns="columns" />
</template>
```

For a status column: `cell: ({ row }) => h(BadgeColumn, { color: row.original.is_active ? 'success' : 'neutral' }, () => (row.original.is_active ? 'Active' : 'Inactive'))`. For a sortable header: `header: ({ column }) => h(Header, { column, label: 'Date' })` with `Header` from `@coleus/support/components/table/Header.vue`.

## `TableActions.vue` (from `muscleGroups/TableActions.vue`)

```vue
<script setup lang="ts">
import DeleteAction from '@coleus/support/components/table/DeleteAction.vue';
import EditAction from '@coleus/support/components/table/EditAction.vue';

defineProps<{
    supplementId: number | string;
}>();
</script>

<template>
    <div class="flex items-center justify-end">
        <EditAction :href="route('pkg.supplements.edit', { supplement: supplementId })" />
        <DeleteAction :href="route('pkg.supplements.destroy', { supplement: supplementId })" />
    </div>
</template>
```

`DeleteAction` takes `:disabled="true"` when the record can't be deleted (it then shows "Cannot delete, currently in use").

## `CreateCard.vue` / `EditCard.vue` (from `weights/CreateCard.vue`, `weights/EditCard.vue`)

```vue
<script setup lang="ts">
import CreateSupplement from '@/components/supplements/Create.vue';
import Header from '@coleus/support/components/card/Header.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <UiCard>
        <template #header>
            <Header title="New Supplement">
                <Link :href="route('pkg.supplements.index')">
                    <UiButton trailing-icon="i-lucide-arrow-right" variant="ghost">All Supplements</UiButton>
                </Link>
            </Header>
        </template>
        <CreateSupplement />
    </UiCard>
</template>
```

`EditCard.vue` is the same with title "Update Supplement" and `<EditSupplement />`.

## `Create.vue` / `Edit.vue` (from `weights/Create.vue`, `weights/Edit.vue`)

```vue
<script setup lang="ts">
import SupplementForm from '@/components/supplements/Form.vue';
import { resourceKey, SupplementRequest, SupplementResource } from '@/components/supplements/supplement';
import Form from '@coleus/support/components/form/Form.vue';
import { onErrorToast, onSuccessToast, ToastType } from '@coleus/support/lib/inertia';
import { useForm } from '@formkit/inertia';
import { inject } from 'vue';

const resource = inject(resourceKey) as SupplementResource;

const form = useForm<SupplementRequest>({
    name: resource.data.name,
    dose: resource.data.dose,
    unit: resource.data.unit,
});

const submit = () =>
    form.post(route('pkg.supplements.store'), {
        ...onSuccessToast(ToastType.STORE_SUCCESS),
        ...onErrorToast(ToastType.ERROR),
    });
</script>

<template>
    <Form :form="form" :submit="submit">
        <template #default="{ value }">
            <SupplementForm :value="value as SupplementRequest" />
        </template>
    </Form>
</template>
```

`Edit.vue` differs only in `form.patch(route('pkg.supplements.update', { supplement: resource.data.id }), { ...onSuccessToast(ToastType.UPDATE_SUCCESS), ... })`.

## `Form.vue` (from `weights/Form.vue`, `exercises/Form.vue`)

```vue
<script setup lang="ts">
import { OptionCollection, SupplementRequest, unitsKey } from '@/components/supplements/supplement';
import { FormKit } from '@formkit/vue';
import { inject } from 'vue';

defineProps<{
    value: SupplementRequest;
}>();

const units = inject(unitsKey) as OptionCollection;
</script>

<template>
    <FormKit type="text" name="name" label="Name" validation="required" />
    <div class="flex items-end gap-2">
        <FormKit type="number" name="dose" label="Dose" validation="required|number" step="0.1" min="0" outer-class="grow" />
        <FormKit type="select" name="unit" label="Unit" :options="units?.data" validation="required" wrapper-class="!mb-0" outer-class="grow-0" />
    </div>
</template>
```

Useful FormKit types already used in the app: `text`, `textarea`, `number`, `select`, `switch` (an on/off value, Nuxt UI's switch), `checkbox` (a group with `:options`), `datetime-local`, `repeater` (with nested fields, see `exercises/Form.vue`). Show a dependent field with `v-if="value?.has_x"` and give it a `key`. Help text goes in `help="…"`.

## Special buttons in `TableActions.vue` (from `frame/components/frames/TableActions.vue`)

The rules are in SKILL.md under "Special buttons". The shape, with one plain action and one confirmed action:

```vue
<script setup lang="ts">
import DeleteAction from '@coleus/support/components/table/DeleteAction.vue';
import EditAction from '@coleus/support/components/table/EditAction.vue';
import ConfirmModal from '@coleus/support/components/ui/modal/ConfirmModal.vue';
import { onErrorToast, onSuccessToast, ToastType } from '@coleus/support/lib/inertia';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    frameId: number | string;
}>();

const confirmingRegenerate = ref(false);

function fetchNow(): void {
    router.post(
        route('frame.fetch', { frame: props.frameId }),
        {},
        {
            preserveScroll: true,
            ...onSuccessToast(ToastType.UPDATE_SUCCESS, 'Fetching new artworks'),
            ...onErrorToast(ToastType.ERROR),
        },
    );
}

function regenerateToken(): void {
    router.post(
        route('frame.token.regenerate', { frame: props.frameId }),
        {},
        {
            ...onSuccessToast(ToastType.UPDATE_SUCCESS, 'Kiosk URL regenerated'),
            ...onErrorToast(ToastType.ERROR),
        },
    );
}
</script>

<template>
    <div class="flex items-center justify-end">
        <UiButton icon="i-lucide-download" label="Fetch now" variant="ghost" color="neutral" @click="fetchNow" />
        <UiButton icon="i-lucide-refresh-cw" label="Regenerate URL" variant="ghost" color="neutral" @click="confirmingRegenerate = true" />
        <EditAction :href="route('frame.edit', { frame: frameId })" />
        <DeleteAction :href="route('frame.destroy', { frame: frameId })" />

        <ConfirmModal
            v-model:open="confirmingRegenerate"
            title="Regenerate the kiosk URL?"
            description="The frame stops working until you open the new URL on it."
            confirm-label="Regenerate"
            @confirm="regenerateToken"
        />
    </div>
</template>
```

On the server, `fetch` returns `back()` so the list stays put, while `regenerateToken` redirects to the edit page. A one-time value the user must copy after such an action (a token, a URL) is shown by redirecting to the edit page and rendering it in a `UiAlert` (`color="warning" variant="subtle"`) above the edit card (frame's `KioskUrlAlert.vue`).

## Extra cards on the edit page

Only when an action has no row to live on, or the user wants it on the edit page, add a second card under the form card in the page:

```vue
<PkgLayout class="flex flex-col gap-2">
    <EditCard />
    <ActionsCard />
</PkgLayout>
```

`ActionsCard.vue` is a `UiCard` with a support `Header` title naming the concern ("Kiosk", "Danger Zone") and one row per action:

```vue
<div class="flex items-center justify-between gap-3">
    <div>
        <p class="font-medium">Regenerate URL</p>
        <p class="text-dimmed text-sm">The current URL stops working.</p>
    </div>
    <UiButton icon="i-lucide-refresh-cw" color="neutral" variant="outline" @click="confirming = true">Regenerate</UiButton>
</div>

<ConfirmModal
    v-model:open="confirming"
    title="Regenerate the URL?"
    description="The frame stops working until you open the new URL on it."
    confirm-label="Regenerate"
    @confirm="regenerate"
/>
```

The action itself is a `router.post/delete(...)` with `onSuccessToast`/`onErrorToast` spread into its options.

## Backend

Controller (from `WeightController`, tightened to the project's CLAUDE.md rules):

```php
public function index(): Response
{
    return Inertia::render('supplements/Index', [
        'collection' => SupplementResource::collection(Pkg::supplement()->index()),
    ]);
}

public function create(): Response
{
    return Inertia::render('supplements/Create', [
        'resource' => SupplementResource::make(Pkg::supplement()->default()),
        'units' => EnumResource::collectionWithNull(DoseUnit::cases()),
    ]);
}

public function store(SupplementRequest $request): RedirectResponse
{
    return to_route('pkg.supplements.edit', [
        'supplement' => Pkg::supplement()->store($request->validated()),
    ]);
}

public function edit(Supplement $supplement): Response
{
    return Inertia::render('supplements/Edit', [
        'resource' => SupplementResource::make($supplement),
        'units' => EnumResource::collectionWithNull(DoseUnit::cases()),
    ]);
}

public function update(SupplementRequest $request, Supplement $supplement): RedirectResponse
{
    Pkg::supplement()->update($supplement, $request->validated());

    return to_route('pkg.supplements.edit', ['supplement' => $supplement]);
}

public function destroy(Supplement $supplement): RedirectResponse
{
    Pkg::supplement()->destroy($supplement);

    return to_route('pkg.supplements.index');
}
```

- Component names are `'<resources>/<Page>'` (camelCase folder, as in `'muscleGroups/Index'`).
- Routes: `Route::resource('supplements', SupplementController::class)->except('show');` inside the package's prefixed, named group.
- `SupplementResource` (a `JsonResource`) shapes every field the page shows, including display strings like `taken_at_for_humans`, and must tolerate an unsaved model on the create page (`$this->taken_at?->diffForHumans()`).
- The list comes from the base `Service::index()` (paginated, ordered by `defaultQuery()`); a package with its own ordering overrides `defaultQuery()`, not the controller.

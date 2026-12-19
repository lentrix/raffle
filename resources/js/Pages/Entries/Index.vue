<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { pluralize } from '@/utils/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    raffle: {
        type: Object,
        required: true,
    },
    entries: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    counts: {
        type: Object,
        required: true,
    },
});

// Filters: status tabs and search (applied shortly after typing stops).
const tabs = [
    { status: 'all', label: 'All' },
    { status: 'non-winners', label: 'Non-winners' },
    { status: 'winners', label: 'Winners' },
];

const search = ref(props.filters.search);

const applyFilters = (status = props.filters.status) => {
    router.get(
        route('raffles.entries.index', props.raffle.id),
        {
            search: search.value || undefined,
            status: status === 'all' ? undefined : status,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

let searchTimer = null;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 300);
});

// Adding one entry.
const nameInput = ref(null);
const entryForm = useForm({
    name: '',
    reference: '',
    description: '',
});

const addEntry = () =>
    entryForm.post(route('raffles.entries.store', props.raffle.id), {
        preserveScroll: true,
        onSuccess: () => {
            entryForm.reset();
            nameInput.value.focus();
        },
    });

// Adding a pasted list of names.
const listForm = useForm({
    names: '',
});

const pastedCount = computed(
    () => listForm.names.split('\n').filter((line) => line.trim() !== '').length,
);

const addList = () =>
    listForm.post(route('raffles.entry-list.store', props.raffle.id), {
        preserveScroll: true,
        onSuccess: () => listForm.reset(),
    });

const showingPaste = ref(false);

// Deleting.
const entryToDelete = ref(null);
const deleting = ref(false);

const deleteEntry = () => {
    router.delete(
        route('raffles.entries.destroy', [props.raffle.id, entryToDelete.value.id]),
        {
            preserveScroll: true,
            onStart: () => (deleting.value = true),
            onFinish: () => {
                deleting.value = false;
                entryToDelete.value = null;
            },
        },
    );
};

// Reinstating a disqualified entry.
const entryToReinstate = ref(null);
const reinstating = ref(false);

const reinstateEntry = () => {
    router.post(
        route('raffles.entries.reinstatement.store', [props.raffle.id, entryToReinstate.value.id]),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (reinstating.value = true),
            onFinish: () => {
                reinstating.value = false;
                entryToReinstate.value = null;
            },
        },
    );
};
</script>

<template>
    <Head :title="`Entries · ${raffle.title}`" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        Entries
                    </h2>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ pluralize(counts.all, 'entry', 'entries') }}
                    </p>
                </div>
                <Link
                    :href="route('raffles.entry-imports.create', raffle.id)"
                    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-marian-500 focus:ring-offset-2"
                >
                    Import CSV
                </Link>
            </div>
        </template>

        <div class="space-y-6 p-4 sm:p-6 lg:p-8">
            <!-- Adding entries -->
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-medium text-gray-900">
                        {{ showingPaste ? 'Paste a list of names' : 'Add an entry' }}
                    </h3>
                    <button
                        type="button"
                        class="text-sm font-medium text-marian-700 hover:text-marian-600"
                        @click="showingPaste = !showingPaste"
                    >
                        {{ showingPaste ? 'Add one entry instead' : 'Paste a list instead' }}
                    </button>
                </div>

                <form
                    v-if="!showingPaste"
                    class="mt-4 grid items-start gap-4 md:grid-cols-[2fr_1fr_2fr_auto]"
                    @submit.prevent="addEntry"
                >
                    <div>
                        <InputLabel for="entry-name" value="Name" />
                        <TextInput
                            id="entry-name"
                            ref="nameInput"
                            v-model="entryForm.name"
                            type="text"
                            class="mt-1 block w-full"
                            required
                        />
                        <InputError class="mt-2" :message="entryForm.errors.name" />
                    </div>
                    <div>
                        <InputLabel for="entry-reference" value="Reference (optional)" />
                        <TextInput
                            id="entry-reference"
                            v-model="entryForm.reference"
                            type="text"
                            placeholder="e.g. ticket no."
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="entryForm.errors.reference" />
                    </div>
                    <div>
                        <InputLabel for="entry-description" value="Description (optional)" />
                        <TextInput
                            id="entry-description"
                            v-model="entryForm.description"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-2" :message="entryForm.errors.description" />
                    </div>
                    <PrimaryButton class="md:mt-6" :disabled="entryForm.processing">
                        Add
                    </PrimaryButton>
                </form>

                <form v-else class="mt-4 space-y-3" @submit.prevent="addList">
                    <InputLabel for="names" value="One name per line" />
                    <textarea
                        id="names"
                        v-model="listForm.names"
                        rows="8"
                        class="block w-full rounded-md border-gray-300 font-mono text-sm shadow-sm focus:border-marian-500 focus:ring-marian-500"
                        placeholder="Juan Dela Cruz&#10;Maria Santos&#10;..."
                    />
                    <InputError :message="listForm.errors.names" />
                    <PrimaryButton :disabled="listForm.processing || pastedCount === 0">
                        Add {{ pluralize(pastedCount, 'entry', 'entries') }}
                    </PrimaryButton>
                </form>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <nav class="flex gap-1 rounded-lg bg-white p-1 shadow-sm">
                    <button
                        v-for="tab in tabs"
                        :key="tab.status"
                        type="button"
                        class="rounded-md px-3 py-1.5 text-sm font-medium"
                        :class="
                            filters.status === tab.status
                                ? 'bg-marian-700 text-white'
                                : 'text-gray-600 hover:bg-marian-50'
                        "
                        @click="applyFilters(tab.status)"
                    >
                        {{ tab.label }}
                        <span class="ml-1 opacity-75">
                            {{ counts[tab.status].toLocaleString() }}
                        </span>
                    </button>
                </nav>

                <TextInput
                    v-model="search"
                    type="search"
                    placeholder="Search name or reference"
                    class="w-full sm:w-72"
                    aria-label="Search entries"
                />
            </div>

            <!-- List -->
            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Name</th>
                            <th class="px-4 py-3 font-medium">Reference</th>
                            <th class="px-4 py-3 font-medium">Description</th>
                            <th class="px-4 py-3 font-medium">Won</th>
                            <th class="px-4 py-3 font-medium">Disqualified</th>
                            <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="entries.data.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-gray-500">
                                {{
                                    counts.all === 0
                                        ? 'No entries yet. Add them above or import a CSV file.'
                                        : 'No entries match.'
                                }}
                            </td>
                        </tr>
                        <tr
                            v-for="entry in entries.data"
                            :key="entry.id"
                            class="hover:bg-marian-50/50"
                        >
                            <td class="px-4 py-3 font-medium text-gray-900">
                                {{ entry.name }}
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ entry.reference || '—' }}
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ entry.description || '' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="draw in entry.won_draws"
                                        :key="draw.id"
                                        class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800"
                                    >
                                        {{ draw.prize.name }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="draw in entry.active_disqualifications"
                                        :key="draw.id"
                                        class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800"
                                    >
                                        {{ draw.prize.name }}
                                    </span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <button
                                    v-if="entry.active_disqualifications.length"
                                    type="button"
                                    class="rounded px-2 py-1 font-medium text-marian-700 hover:bg-marian-50"
                                    @click="entryToReinstate = entry"
                                >
                                    Reinstate
                                </button>
                                <Link
                                    :href="route('raffles.entries.edit', [raffle.id, entry.id])"
                                    class="rounded px-2 py-1 font-medium text-marian-700 hover:bg-marian-50"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    class="rounded px-2 py-1 font-medium text-red-600 hover:bg-red-50"
                                    @click="entryToDelete = entry"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :paginator="entries" />
        </div>

        <Modal :show="entryToDelete !== null" max-width="md" @close="entryToDelete = null">
            <div v-if="entryToDelete" class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    Delete "{{ entryToDelete.name }}"?
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    Entries that have already been drawn can't be deleted.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="entryToDelete = null">
                        Cancel
                    </SecondaryButton>
                    <DangerButton :disabled="deleting" @click="deleteEntry">
                        Delete entry
                    </DangerButton>
                </div>
            </div>
        </Modal>

        <Modal :show="entryToReinstate !== null" max-width="md" @close="entryToReinstate = null">
            <div v-if="entryToReinstate" class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    Reinstate "{{ entryToReinstate.name }}"?
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    They can be drawn again like any other entry. They don't get
                    back the prize they lost, and the disqualification stays in
                    the draw history.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="entryToReinstate = null">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton :disabled="reinstating" @click="reinstateEntry">
                        Reinstate entry
                    </PrimaryButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

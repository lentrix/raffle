<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatPeso, pluralize } from '@/utils/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    raffle: {
        type: Object,
        required: true,
    },
    prizes: {
        type: Array,
        required: true,
    },
});

// Prizes in drawing order. Moves show at once and are then saved.
const ordered = ref([...props.prizes]);
watch(
    () => props.prizes,
    (prizes) => (ordered.value = [...prizes]),
);

const totalWinners = computed(() =>
    props.prizes.reduce((sum, prize) => sum + prize.quantity, 0),
);

const move = (index, offset) => {
    const target = index + offset;
    const list = [...ordered.value];
    [list[index], list[target]] = [list[target], list[index]];
    ordered.value = list;

    router.put(
        route('raffles.prize-order.update', props.raffle.id),
        { prizes: list.map((prize) => prize.id) },
        { preserveScroll: true },
    );
};

const prizeToDelete = ref(null);
const deleting = ref(false);

const deletePrize = () => {
    router.delete(
        route('raffles.prizes.destroy', [props.raffle.id, prizeToDelete.value.id]),
        {
            preserveScroll: true,
            onStart: () => (deleting.value = true),
            onFinish: () => {
                deleting.value = false;
                prizeToDelete.value = null;
            },
        },
    );
};
</script>

<template>
    <Head :title="`Prizes · ${raffle.title}`" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        Prizes
                    </h2>
                    <p v-if="prizes.length" class="mt-1 text-sm text-gray-600">
                        {{ pluralize(prizes.length, 'prize') }} ·
                        {{ pluralize(totalWinners, 'winner') }} to draw
                    </p>
                </div>
                <Link
                    :href="route('raffles.prizes.create', raffle.id)"
                    class="inline-flex items-center rounded-md bg-marian-700 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-marian-600 focus:outline-none focus:ring-2 focus:ring-marian-500 focus:ring-offset-2"
                >
                    Add prize
                </Link>
            </div>
        </template>

        <div class="space-y-4 p-4 sm:p-6 lg:p-8">
            <div
                v-if="ordered.length === 0"
                class="rounded-lg bg-white p-10 text-center shadow-sm"
            >
                <p class="text-gray-600">This raffle has no prizes yet.</p>
                <Link
                    :href="route('raffles.prizes.create', raffle.id)"
                    class="mt-3 inline-block font-medium text-marian-700 hover:text-marian-600"
                >
                    Add the first prize
                </Link>
            </div>

            <template v-else>
                <p class="text-sm text-gray-600">
                    Prizes are drawn from top to bottom. Use the arrows to
                    change the order.
                </p>

                <ul class="divide-y divide-gray-100 rounded-lg bg-white shadow-sm">
                    <li
                        v-for="(prize, index) in ordered"
                        :key="prize.id"
                        class="flex flex-wrap items-center gap-4 p-4"
                    >
                        <span
                            class="w-6 text-center text-sm font-semibold text-gray-400"
                        >
                            {{ index + 1 }}
                        </span>

                        <div
                            class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-md bg-gray-100"
                        >
                            <img
                                v-if="prize.photo_url"
                                :src="prize.photo_url"
                                :alt="prize.name"
                                class="h-full w-full object-cover"
                            />
                            <svg
                                v-else
                                class="h-8 w-8 text-gray-300"
                                viewBox="0 0 24 24"
                                fill="currentColor"
                                aria-hidden="true"
                            >
                                <path
                                    d="M9.375 3a1.875 1.875 0 0 0 0 3.75h1.875v4.5H3.375A1.875 1.875 0 0 1 1.5 9.375v-.75c0-1.036.84-1.875 1.875-1.875h3.193A3.375 3.375 0 0 1 12 2.753a3.375 3.375 0 0 1 5.432 3.997h3.193c1.035 0 1.875.84 1.875 1.875v.75c0 1.036-.84 1.875-1.875 1.875H12.75v-4.5h1.875a1.875 1.875 0 1 0-1.875-1.875V6.75h-1.5V4.875C11.25 3.839 10.41 3 9.375 3ZM11.25 12.75H3v6.75a2.25 2.25 0 0 0 2.25 2.25h6v-9ZM12.75 12.75v9h6.75a2.25 2.25 0 0 0 2.25-2.25v-6.75h-9Z"
                                />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-gray-900">
                                {{ prize.name }}
                            </p>
                            <p class="text-sm text-gray-600">
                                <span v-if="prize.value">
                                    {{ formatPeso(prize.value) }} ·
                                </span>
                                <span v-if="prize.donor">
                                    Donated by {{ prize.donor }} ·
                                </span>
                                {{ prize.won_draws_count }} of
                                {{ pluralize(prize.quantity, 'winner') }} drawn
                            </p>
                        </div>

                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                class="rounded p-2 text-gray-500 hover:bg-marian-50 hover:text-marian-800 disabled:opacity-30 disabled:hover:bg-transparent"
                                :disabled="index === 0"
                                :aria-label="`Move ${prize.name} up`"
                                @click="move(index, -1)"
                            >
                                ▲
                            </button>
                            <button
                                type="button"
                                class="rounded p-2 text-gray-500 hover:bg-marian-50 hover:text-marian-800 disabled:opacity-30 disabled:hover:bg-transparent"
                                :disabled="index === ordered.length - 1"
                                :aria-label="`Move ${prize.name} down`"
                                @click="move(index, 1)"
                            >
                                ▼
                            </button>
                            <Link
                                :href="route('raffles.prizes.edit', [raffle.id, prize.id])"
                                class="rounded px-3 py-2 text-sm font-medium text-marian-700 hover:bg-marian-50"
                            >
                                Edit
                            </Link>
                            <button
                                type="button"
                                class="rounded px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                                @click="prizeToDelete = prize"
                            >
                                Delete
                            </button>
                        </div>
                    </li>
                </ul>
            </template>
        </div>

        <Modal :show="prizeToDelete !== null" @close="prizeToDelete = null">
            <div v-if="prizeToDelete" class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    Delete "{{ prizeToDelete.name }}"?
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    Prizes that have already been drawn can't be deleted.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="prizeToDelete = null">
                        Cancel
                    </SecondaryButton>
                    <DangerButton :disabled="deleting" @click="deletePrize">
                        Delete prize
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

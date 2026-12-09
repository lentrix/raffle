<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate, pluralize } from '@/utils/format';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    raffle: { type: Object, required: true },
    prizes: { type: Array, required: true },
    stats: { type: Object, required: true },
});

const progress = computed(() =>
    props.stats.winnerSlots === 0
        ? 0
        : Math.round((props.stats.winners / props.stats.winnerSlots) * 100),
);

const cards = computed(() => [
    {
        label: 'Entries',
        value: props.stats.entries,
        detail: `${props.stats.nonWinning.toLocaleString()} haven't won yet`,
        href: route('raffles.entries.index', props.raffle.id),
    },
    {
        label: 'Prizes',
        value: props.stats.prizes,
        detail: `${props.stats.prizesToDraw.toLocaleString()} still to draw`,
        href: route('raffles.prizes.index', props.raffle.id),
    },
    {
        label: 'Winners',
        value: props.stats.winners,
        detail: `${props.stats.claimed.toLocaleString()} claimed their prize`,
        href: route('raffles.winners.index', props.raffle.id),
    },
    {
        label: 'Disqualified',
        value: props.stats.disqualified,
        detail: 'See the draw history',
        href: route('raffles.draw-history.index', props.raffle.id),
    },
]);

// Duplicating.
const showingDuplicate = ref(false);
const duplicateForm = useForm({ include_entries: false });

const duplicate = () =>
    duplicateForm.post(route('raffles.duplicates.store', props.raffle.id), {
        onFinish: () => (showingDuplicate.value = false),
    });
</script>

<template>
    <Head :title="raffle.title" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <img
                        v-if="raffle.logo_url"
                        :src="raffle.logo_url"
                        alt=""
                        class="h-12 max-w-[8rem] object-contain"
                    />
                    <div>
                        <div class="flex items-center gap-3">
                            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                                {{ raffle.title }}
                            </h2>
                            <StatusBadge :status="raffle.status" />
                        </div>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ formatDate(raffle.date) }}
                            <template v-if="raffle.venue"> · {{ raffle.venue }}</template>
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3">
                    <SecondaryButton @click="showingDuplicate = true">
                        Duplicate
                    </SecondaryButton>
                    <Link
                        :href="route('raffles.edit', raffle.id)"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-marian-500 focus:ring-offset-2"
                    >
                        Edit details
                    </Link>
                    <Link
                        :href="route('raffles.draws.index', raffle.id)"
                        class="inline-flex items-center rounded-md bg-marian-700 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-marian-600 focus:outline-none focus:ring-2 focus:ring-marian-500 focus:ring-offset-2"
                    >
                        Go to draw
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-6 p-4 sm:p-6 lg:p-8">
            <p
                v-if="raffle.description"
                class="max-w-3xl whitespace-pre-line text-gray-700"
            >
                {{ raffle.description }}
            </p>

            <!-- Stats -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Link
                    v-for="card in cards"
                    :key="card.label"
                    :href="card.href"
                    class="rounded-lg bg-white p-5 shadow-sm transition hover:ring-2 hover:ring-marian-200"
                >
                    <p class="text-sm font-medium text-gray-500">{{ card.label }}</p>
                    <p class="mt-1 text-3xl font-semibold text-marian-700">
                        {{ card.value.toLocaleString() }}
                    </p>
                    <p class="mt-1 text-sm text-gray-600">{{ card.detail }}</p>
                </Link>
            </div>

            <!-- Draw progress -->
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="font-medium text-gray-900">Draw progress</h3>
                    <p class="text-sm text-gray-600">
                        {{ stats.winners.toLocaleString() }} of
                        {{ pluralize(stats.winnerSlots, 'winner') }} drawn
                    </p>
                </div>
                <div class="mt-3 h-3 overflow-hidden rounded-full bg-gray-100">
                    <div
                        class="h-full rounded-full bg-marian-600 transition-all"
                        :style="{ width: `${progress}%` }"
                    />
                </div>

                <ul v-if="prizes.length" class="mt-5 divide-y divide-gray-100">
                    <li
                        v-for="(prize, index) in prizes"
                        :key="prize.id"
                        class="flex items-center gap-3 py-2 text-sm"
                    >
                        <span class="w-6 text-gray-400">{{ index + 1 }}</span>
                        <span class="min-w-0 flex-1 truncate text-gray-900">{{ prize.name }}</span>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="
                                prize.won_draws_count >= prize.quantity
                                    ? 'bg-green-100 text-green-800'
                                    : prize.won_draws_count > 0
                                      ? 'bg-amber-100 text-amber-800'
                                      : 'bg-gray-100 text-gray-600'
                            "
                        >
                            {{ prize.won_draws_count }} / {{ prize.quantity }}
                        </span>
                    </li>
                </ul>
                <p v-else class="mt-4 text-sm text-gray-600">
                    No prizes yet.
                    <Link
                        :href="route('raffles.prizes.create', raffle.id)"
                        class="font-medium text-marian-700 hover:text-marian-600"
                    >
                        Add a prize
                    </Link>
                </p>
            </div>
        </div>

        <Modal :show="showingDuplicate" max-width="md" @close="showingDuplicate = false">
            <form class="p-6" @submit.prevent="duplicate">
                <h2 class="text-lg font-medium text-gray-900">Duplicate this raffle?</h2>
                <p class="mt-1 text-sm text-gray-600">
                    The copy gets the same details, logo and prizes, and starts as
                    a draft. Draw results are not copied.
                </p>
                <label class="mt-4 flex items-center gap-2 text-sm text-gray-700">
                    <Checkbox v-model:checked="duplicateForm.include_entries" />
                    Also copy the {{ pluralize(stats.entries, 'entry', 'entries') }}
                </label>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="showingDuplicate = false">Cancel</SecondaryButton>
                    <PrimaryButton :disabled="duplicateForm.processing">Duplicate</PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>

<script setup>
import StatusBadge from '@/Components/StatusBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate } from '@/utils/format';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    raffle: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head :title="raffle.title" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <h2
                            class="text-xl font-semibold leading-tight text-gray-800"
                        >
                            {{ raffle.title }}
                        </h2>
                        <StatusBadge :status="raffle.status" />
                    </div>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ formatDate(raffle.date) }}
                        <template v-if="raffle.venue">
                            · {{ raffle.venue }}</template
                        >
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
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

            <div class="grid max-w-3xl gap-4 sm:grid-cols-2">
                <Link
                    :href="route('raffles.prizes.index', raffle.id)"
                    class="rounded-lg bg-white p-6 shadow-sm transition hover:ring-2 hover:ring-marian-200"
                >
                    <p class="text-sm font-medium text-gray-500">Prizes</p>
                    <p class="mt-1 text-3xl font-semibold text-marian-700">
                        {{ raffle.prizes_count.toLocaleString() }}
                    </p>
                    <p class="mt-2 text-sm font-medium text-marian-700">
                        Manage prizes →
                    </p>
                </Link>
                <Link
                    :href="route('raffles.entries.index', raffle.id)"
                    class="rounded-lg bg-white p-6 shadow-sm transition hover:ring-2 hover:ring-marian-200"
                >
                    <p class="text-sm font-medium text-gray-500">Entries</p>
                    <p class="mt-1 text-3xl font-semibold text-marian-700">
                        {{ raffle.entries_count.toLocaleString() }}
                    </p>
                    <p class="mt-2 text-sm font-medium text-marian-700">
                        Manage entries →
                    </p>
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

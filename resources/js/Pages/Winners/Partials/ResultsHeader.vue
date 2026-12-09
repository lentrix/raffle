<script setup>
import { Link } from '@inertiajs/vue3';

// Heading, tabs and export links shared by the Winners and Draw history pages.
defineProps({
    raffle: { type: Object, required: true },
});

const exportClass =
    'inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-marian-500 focus:ring-offset-2';
</script>

<template>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Results</h2>
            <nav class="mt-3 flex gap-1">
                <Link
                    v-for="tab in [
                        { route: 'raffles.winners.index', label: 'Winners by prize' },
                        { route: 'raffles.draw-history.index', label: 'Draw history' },
                    ]"
                    :key="tab.route"
                    :href="route(tab.route, raffle.id)"
                    class="rounded-md px-3 py-1.5 text-sm font-medium"
                    :class="
                        route().current(tab.route)
                            ? 'bg-marian-700 text-white'
                            : 'text-gray-600 hover:bg-marian-50'
                    "
                >
                    {{ tab.label }}
                </Link>
            </nav>
        </div>

        <div class="flex flex-wrap gap-2">
            <a :href="route('raffles.winners.csv', raffle.id)" :class="exportClass">
                Export CSV
            </a>
            <a :href="route('raffles.winners.pdf', raffle.id)" :class="exportClass">
                Download PDF
            </a>
            <a
                :href="route('raffles.winners.print', raffle.id)"
                target="_blank"
                rel="noopener"
                :class="exportClass"
            >
                Print
            </a>
        </div>
    </div>
</template>

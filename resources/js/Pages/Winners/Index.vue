<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ResultsHeader from '@/Pages/Winners/Partials/ResultsHeader.vue';
import { formatDateTime, formatPeso, pluralize } from '@/utils/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    raffle: { type: Object, required: true },
    prizes: { type: Array, required: true },
});

const totalWinners = computed(() =>
    props.prizes.reduce((sum, prize) => sum + prize.won_draws_count, 0),
);

const updating = ref(null);

const toggleClaim = (draw) => {
    const name = draw.claimed_at ? 'raffles.draws.claim.destroy' : 'raffles.draws.claim.store';

    router.visit(route(name, [props.raffle.id, draw.id]), {
        method: draw.claimed_at ? 'delete' : 'post',
        preserveScroll: true,
        onStart: () => (updating.value = draw.id),
        onFinish: () => (updating.value = null),
    });
};
</script>

<template>
    <Head :title="`Winners · ${raffle.title}`" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <ResultsHeader :raffle="raffle" />
        </template>

        <div class="space-y-6 p-4 sm:p-6 lg:p-8">
            <p v-if="totalWinners === 0" class="rounded-lg bg-white p-10 text-center text-gray-600 shadow-sm">
                No winners yet.
                <Link
                    :href="route('raffles.draws.index', raffle.id)"
                    class="font-medium text-marian-700 hover:text-marian-600"
                >
                    Go to the draw
                </Link>
            </p>

            <section
                v-for="(prize, index) in prizes"
                :key="prize.id"
                class="overflow-hidden rounded-lg bg-white shadow-sm"
            >
                <div class="flex flex-wrap items-center gap-4 border-b border-gray-100 p-4">
                    <img
                        v-if="prize.photo_url"
                        :src="prize.photo_url"
                        :alt="prize.name"
                        class="h-12 w-12 rounded-md object-cover"
                    />
                    <div class="min-w-0 flex-1">
                        <h3 class="font-medium text-gray-900">
                            {{ index + 1 }}. {{ prize.name }}
                        </h3>
                        <p class="text-sm text-gray-600">
                            <span v-if="prize.value">{{ formatPeso(prize.value) }} · </span>
                            <span v-if="prize.donor">Donated by {{ prize.donor }} · </span>
                            {{ prize.won_draws_count }} of
                            {{ pluralize(prize.quantity, 'winner') }} drawn
                        </p>
                    </div>
                </div>

                <p v-if="prize.won_draws.length === 0" class="px-4 py-3 text-sm text-gray-500">
                    Not drawn yet.
                </p>
                <table v-else class="min-w-full divide-y divide-gray-100 text-sm">
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="draw in prize.won_draws" :key="draw.id">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-900">{{ draw.entry.name }}</p>
                                <p
                                    v-if="draw.entry.reference || draw.entry.description"
                                    class="text-gray-500"
                                >
                                    {{ [draw.entry.reference, draw.entry.description].filter(Boolean).join(' · ') }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                Drawn {{ formatDateTime(draw.drawn_at) }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <span
                                    v-if="draw.claimed_at"
                                    class="mr-2 rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800"
                                    :title="`Claimed ${formatDateTime(draw.claimed_at)}`"
                                >
                                    Claimed
                                </span>
                                <button
                                    type="button"
                                    class="rounded-md px-3 py-1.5 text-sm font-medium disabled:opacity-50"
                                    :class="
                                        draw.claimed_at
                                            ? 'text-gray-600 hover:bg-gray-100'
                                            : 'bg-marian-700 text-white hover:bg-marian-600'
                                    "
                                    :disabled="updating === draw.id"
                                    @click="toggleClaim(draw)"
                                >
                                    {{ draw.claimed_at ? 'Undo' : 'Mark as claimed' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </AuthenticatedLayout>
</template>

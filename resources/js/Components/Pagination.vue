<script setup>
import { Link } from '@inertiajs/vue3';

// Page links for a Laravel paginator passed as an Inertia prop.
defineProps({
    paginator: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div
        v-if="paginator.last_page > 1"
        class="flex flex-wrap items-center justify-between gap-3 text-sm"
    >
        <p class="text-gray-600">
            Showing {{ paginator.from }}–{{ paginator.to }} of
            {{ paginator.total }}
        </p>

        <nav class="flex flex-wrap gap-1" aria-label="Pagination">
            <template v-for="(link, index) in paginator.links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="rounded-md border px-3 py-1"
                    :class="
                        link.active
                            ? 'border-marian-700 bg-marian-700 text-white'
                            : 'border-gray-300 bg-white text-gray-700 hover:bg-marian-50'
                    "
                    ><span v-html="link.label"
                /></Link>
                <span
                    v-else
                    class="rounded-md border border-gray-200 px-3 py-1 text-gray-400"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>

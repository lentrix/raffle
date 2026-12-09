<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

// A sidebar navigation link.
const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
});

const classes = computed(() =>
    props.active
        ? 'flex items-center gap-3 rounded-md bg-marian-700 px-3 py-2 text-sm font-medium text-white'
        : 'flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-marian-50 hover:text-marian-800 focus:outline-none focus:ring-2 focus:ring-marian-500',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>

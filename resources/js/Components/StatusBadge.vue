<script setup>
import { computed } from 'vue';

// Badge for a raffle status: draft, ongoing or completed.
const props = defineProps({
    status: {
        type: String,
        required: true,
    },
});

const styles = {
    draft: 'bg-gray-100 text-gray-700',
    ongoing: 'bg-amber-100 text-amber-800',
    completed: 'bg-green-100 text-green-800',
};

const label = computed(
    () => props.status.charAt(0).toUpperCase() + props.status.slice(1),
);
</script>

<template>
    <span
        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
        :class="styles[status] ?? styles.draft"
    >
        {{ label }}
    </span>
</template>

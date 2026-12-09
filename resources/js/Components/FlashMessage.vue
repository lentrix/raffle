<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';

// Shows the session's success/error message as a toast after each visit.
const page = usePage();
const message = ref(null);
let timer = null;

const show = (flash) => {
    const text = flash?.success || flash?.error;

    if (!text) {
        return;
    }

    message.value = { text, type: flash.success ? 'success' : 'error' };
    clearTimeout(timer);
    timer = setTimeout(() => (message.value = null), 4000);
};

// Message of the visit that rendered this page, then of every later visit
// (a visit can return to the same page component without remounting it).
show(page.props.flash);

const removeListener = router.on('success', (event) =>
    show(event.detail.page.props.flash),
);

onUnmounted(() => {
    clearTimeout(timer);
    removeListener();
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="opacity-0"
    >
        <div
            v-if="message"
            role="status"
            class="fixed bottom-4 right-4 z-50 flex items-center gap-3 rounded-md px-4 py-3 text-sm font-medium text-white shadow-lg"
            :class="message.type === 'success' ? 'bg-marian-700' : 'bg-red-600'"
        >
            {{ message.text }}
            <button
                type="button"
                class="text-white/80 hover:text-white"
                aria-label="Dismiss"
                @click="message = null"
            >
                &times;
            </button>
        </div>
    </Transition>
</template>

<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-marian-50 pt-6 sm:justify-center sm:pt-0"
    >
        <Link href="/" class="flex flex-col items-center gap-2">
            <ApplicationLogo class="h-20 w-20 fill-current text-marian-700" />
            <span class="text-2xl font-semibold text-marian-900">
                {{ $page.props.appName }}
            </span>
        </Link>

        <div
            class="mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg"
        >
            <slot />
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import NavLink from '@/Components/NavLink.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    // When the page belongs to a raffle, the sidebar shows that raffle's sections.
    raffle: {
        type: Object,
        default: null,
    },
});

const showingSidebar = ref(false);
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <!-- Main header -->
        <header
            class="fixed inset-x-0 top-0 z-30 flex h-16 items-center justify-between bg-marian-700 px-4 text-white shadow sm:px-6"
        >
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    class="rounded-md p-2 hover:bg-marian-600 focus:outline-none focus:ring-2 focus:ring-white lg:hidden"
                    aria-label="Toggle navigation"
                    @click="showingSidebar = !showingSidebar"
                >
                    <svg
                        class="h-6 w-6"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>
                </button>

                <Link
                    :href="route('raffles.index')"
                    class="flex items-center gap-2"
                >
                    <ApplicationLogo class="h-8 w-8 fill-current" />
                    <span class="text-lg font-semibold">
                        {{ $page.props.appName }}
                    </span>
                </Link>
            </div>

            <Dropdown align="right" width="48">
                <template #trigger>
                    <button
                        type="button"
                        class="inline-flex items-center rounded-md px-3 py-2 text-sm font-medium transition hover:bg-marian-600 focus:outline-none focus:ring-2 focus:ring-white"
                    >
                        {{ $page.props.auth.user.name }}

                        <svg
                            class="-me-0.5 ms-2 h-4 w-4"
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </button>
                </template>

                <template #content>
                    <DropdownLink :href="route('profile.edit')">
                        Profile
                    </DropdownLink>
                    <DropdownLink
                        :href="route('logout')"
                        method="post"
                        as="button"
                    >
                        Log Out
                    </DropdownLink>
                </template>
            </Dropdown>
        </header>

        <!-- Sidebar backdrop (small screens) -->
        <div
            v-show="showingSidebar"
            class="fixed inset-0 z-10 bg-gray-900/40 lg:hidden"
            @click="showingSidebar = false"
        />

        <!-- Main navigation -->
        <aside
            class="fixed bottom-0 left-0 top-16 z-20 w-64 overflow-y-auto border-r border-gray-200 bg-white p-4 transition-transform lg:translate-x-0"
            :class="showingSidebar ? 'translate-x-0' : '-translate-x-full'"
        >
            <nav class="space-y-1">
                <NavLink
                    :href="route('raffles.index')"
                    :active="
                        route().current('raffles.index') ||
                        route().current('raffles.create')
                    "
                >
                    All raffles
                </NavLink>
            </nav>

            <div v-if="raffle" class="mt-6">
                <p
                    class="truncate px-3 text-xs font-semibold uppercase tracking-wider text-gray-400"
                    :title="raffle.title"
                >
                    {{ raffle.title }}
                </p>
                <nav class="mt-2 space-y-1">
                    <NavLink
                        :href="route('raffles.show', raffle.id)"
                        :active="route().current('raffles.show')"
                    >
                        Overview
                    </NavLink>
                    <NavLink
                        :href="route('raffles.prizes.index', raffle.id)"
                        :active="route().current('raffles.prizes.*')"
                    >
                        Prizes
                    </NavLink>
                    <NavLink
                        :href="route('raffles.entries.index', raffle.id)"
                        :active="
                            route().current('raffles.entries.*') ||
                            route().current('raffles.entry-imports.*')
                        "
                    >
                        Entries
                    </NavLink>
                    <NavLink
                        :href="route('raffles.draws.index', raffle.id)"
                        :active="route().current('raffles.draws.index')"
                    >
                        Draw
                    </NavLink>
                    <NavLink
                        :href="route('raffles.winners.index', raffle.id)"
                        :active="
                            route().current('raffles.winners.*') ||
                            route().current('raffles.draw-history.*')
                        "
                    >
                        Winners
                    </NavLink>
                    <NavLink
                        :href="route('raffles.edit', raffle.id)"
                        :active="route().current('raffles.edit')"
                    >
                        Details
                    </NavLink>
                </nav>
            </div>
        </aside>

        <div class="pt-16 lg:pl-64">
            <!-- Page heading -->
            <div v-if="$slots.header" class="bg-white shadow">
                <div class="px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </div>

            <main>
                <slot />
            </main>
        </div>

        <FlashMessage />
    </div>
</template>

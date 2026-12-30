<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import ToastMessage from '@/Components/ToastMessage.vue';
import { Link } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import SidebarContent from './Partials/SidebarContent.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// A native modal dialog keeps focus inside, closes on Escape and returns focus to the menu button.
const drawer = ref();

const openDrawer = () => {
    drawer.value.showModal();
    document.body.style.overflow = 'hidden';
};

const unlockScroll = () => {
    document.body.style.overflow = '';
};

// The drawer is hidden from this width on, so it must not stay open behind the sidebar.
const desktop = window.matchMedia('(min-width: 1024px)');
const closeOnDesktop = () => desktop.matches && drawer.value?.close();

onMounted(() => desktop.addEventListener('change', closeOnDesktop));

onUnmounted(() => {
    desktop.removeEventListener('change', closeOnDesktop);
    unlockScroll();
});
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <a
            href="#content"
            class="sr-only z-50 rounded-md bg-white px-4 py-2 text-sm font-medium text-indigo-700 shadow focus:not-sr-only focus:fixed focus:left-4 focus:top-4"
        >
            Skip to content
        </a>

        <aside
            class="fixed inset-y-0 left-0 hidden w-64 flex-col border-r border-gray-200 bg-white lg:flex"
        >
            <Link
                :href="route('dashboard')"
                class="flex h-16 shrink-0 items-center gap-3 px-6 text-sm font-semibold text-gray-900"
            >
                <ApplicationLogo class="h-8 w-8 fill-current text-indigo-600" aria-hidden="true" />
                {{ appName }}
            </Link>
            <SidebarContent class="min-h-0 flex-1" />
        </aside>

        <header
            class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-gray-200 bg-white px-4 sm:px-6 lg:hidden"
        >
            <button
                type="button"
                class="-ms-2 rounded-md p-2.5 text-gray-600 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                aria-haspopup="dialog"
                @click="openDrawer"
            >
                <span class="sr-only">Open menu</span>
                <AppIcon name="menu" class="h-6 w-6" />
            </button>
            <Link
                :href="route('dashboard')"
                class="min-w-0 flex-1 truncate text-sm font-semibold text-gray-900"
            >
                {{ appName }}
            </Link>
            <RoleBadge :role="$page.props.auth.user.role" />
        </header>

        <dialog
            ref="drawer"
            aria-label="Menu"
            class="m-0 h-dvh max-h-none w-72 max-w-[85vw] bg-white p-0 shadow-xl backdrop:bg-gray-900/50 open:animate-slide-in motion-reduce:animate-none"
            @click.self="drawer.close()"
            @close="unlockScroll"
        >
            <div class="flex h-full flex-col">
                <div class="flex h-16 shrink-0 items-center justify-between ps-6 pe-3">
                    <span class="text-sm font-semibold text-gray-900">{{ appName }}</span>
                    <button
                        type="button"
                        class="rounded-md p-2.5 text-gray-600 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        @click="drawer.close()"
                    >
                        <span class="sr-only">Close menu</span>
                        <AppIcon name="close" />
                    </button>
                </div>
                <SidebarContent class="min-h-0 flex-1" />
            </div>
        </dialog>

        <main id="content" tabindex="-1" class="focus:outline-none lg:ps-64">
            <div v-if="$slots.header" class="border-b border-gray-200 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </div>

            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <FlashMessage />
                <slot />
            </div>
        </main>

        <ToastMessage />
    </div>
</template>

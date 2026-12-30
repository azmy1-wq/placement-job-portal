<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    links: { type: Object, required: true },
    /** Pass the paginator's meta to show page numbers as well. */
    meta: { type: Object, default: null },
});

// Laravel puts the previous and next links first and last. They are shown separately here.
const pages = computed(() => props.meta?.links.slice(1, -1) ?? []);

const buttonClass =
    'inline-flex min-h-10 items-center rounded-md border border-gray-300 bg-white px-4 font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
</script>

<template>
    <nav
        v-if="links.prev || links.next"
        class="mt-6 flex items-center justify-between gap-2 text-sm"
        aria-label="Pagination"
    >
        <Link v-if="links.prev" :href="links.prev" :class="buttonClass" rel="prev">Previous</Link>
        <span v-else :class="buttonClass" class="invisible" aria-hidden="true">Previous</span>

        <template v-if="meta">
            <p class="text-gray-600 sm:hidden">Page {{ meta.current_page }} of {{ meta.last_page }}</p>
            <ul class="hidden gap-1 sm:flex">
                <li v-for="(page, index) in pages" :key="index">
                    <Link
                        v-if="page.url"
                        :href="page.url"
                        :aria-label="`Page ${page.label}`"
                        :aria-current="page.active ? 'page' : undefined"
                        class="inline-flex h-10 min-w-10 items-center justify-center rounded-md px-2 font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="page.active ? 'bg-indigo-600 text-white' : 'text-gray-700 hover:bg-gray-200'"
                    >
                        {{ page.label }}
                    </Link>
                    <span v-else class="inline-flex h-10 items-center px-2 text-gray-600">…</span>
                </li>
            </ul>
        </template>

        <Link v-if="links.next" :href="links.next" :class="buttonClass" rel="next">Next</Link>
        <span v-else :class="buttonClass" class="invisible" aria-hidden="true">Next</span>
    </nav>
</template>

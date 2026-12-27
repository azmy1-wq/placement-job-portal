<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ href: { type: String, required: true } });
</script>

<template>
    <Link
        :href="href"
        class="inline-flex items-center justify-center gap-2 rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
    >
        <slot />
    </Link>
</template>

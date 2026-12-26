<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ links: { type: Object, required: true } });
</script>

<template>
    <nav
        v-if="links.prev || links.next"
        class="mt-6 flex justify-between text-sm text-indigo-600"
        aria-label="Pagination"
    >
        <Link v-if="links.prev" :href="links.prev">Previous</Link>
        <span v-else />
        <Link v-if="links.next" :href="links.next">Next</Link>
    </nav>
</template>

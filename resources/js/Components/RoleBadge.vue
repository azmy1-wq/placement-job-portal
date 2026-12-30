<script setup>
import { label } from '@/Composables/useLabels';

defineProps({ role: { type: String, required: true } });

const colors = {
    candidate: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    employer: 'bg-teal-50 text-teal-700 ring-teal-600/20',
    admin: 'bg-gray-100 text-gray-700 ring-gray-500/20',
};
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="colors[role]"
    >
        <span class="sr-only">Signed in as </span>{{ label(role) }}
    </span>
</template>

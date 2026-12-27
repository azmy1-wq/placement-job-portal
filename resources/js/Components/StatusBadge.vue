<script setup>
import { label } from '@/Composables/useLabels';

defineProps({ status: { type: String, required: true } });

const colors = {
    submitted: 'bg-gray-100 text-gray-700',
    under_review: 'bg-gray-100 text-gray-700',
    shortlisted: 'bg-indigo-50 text-indigo-700',
    interview: 'bg-indigo-50 text-indigo-700',
    offered: 'bg-green-50 text-green-800',
    hired: 'bg-green-50 text-green-800',
    rejected: 'bg-red-50 text-red-800',
    withdrawn: 'bg-gray-100 text-gray-700',
};
</script>

<template>
    <span
        class="inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium"
        :class="colors[status]"
    >
        {{ label(status) }}
    </span>
</template>

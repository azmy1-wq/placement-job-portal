<script setup>
import { formatDate } from '@/Composables/useFormat';
import { label } from '@/Composables/useLabels';

/** Every step of one application, oldest first. */
defineProps({ history: { type: Array, required: true } });
</script>

<template>
    <ol class="border-s-2 border-gray-200 ps-4 text-sm">
        <li v-for="change in history" :key="change.id" class="py-1.5">
            <span class="font-medium text-gray-900">{{ label(change.to_status) }}</span>
            <time :datetime="change.created_at" class="ms-2 text-gray-600">{{ formatDate(change.created_at) }}</time>
            <span v-if="change.note" class="block break-words text-gray-600">Employer note: {{ change.note }}</span>
        </li>
    </ol>
</template>

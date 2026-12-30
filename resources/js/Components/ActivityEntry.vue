<script setup>
import { actionLabel, label } from '@/Composables/useLabels';

defineProps({ entry: { type: Object, required: true } });

const formatTime = (iso) => new Date(iso).toLocaleString('en', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <li class="gap-4 py-3 sm:flex sm:justify-between">
        <div class="min-w-0 break-words">
            <p class="font-medium text-gray-900">
                {{ actionLabel(entry.action) }}
                <span class="font-normal text-gray-600">({{ entry.subject_type }} {{ entry.subject_id }})</span>
            </p>
            <p v-if="entry.properties.title || entry.properties.name" class="text-gray-900">
                {{ entry.properties.title ?? entry.properties.name }}
            </p>
            <p v-if="entry.properties.previous_name" class="text-gray-600">Before: {{ entry.properties.previous_name }}</p>
            <p v-if="entry.properties.to" class="text-gray-600">
                {{ label(entry.properties.from) }} to {{ label(entry.properties.to).toLowerCase() }}
            </p>
            <p v-if="entry.properties.reason" class="text-gray-600">Reason: {{ entry.properties.reason }}</p>
        </div>
        <p class="shrink-0 text-gray-600 sm:text-right">
            {{ entry.user ? `${entry.user.name} (${entry.user.role})` : 'Deleted account' }}
            <time class="block" :datetime="entry.created_at">{{ formatTime(entry.created_at) }}</time>
        </p>
    </li>
</template>

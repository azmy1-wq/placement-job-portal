<script setup>
/** Labelled horizontal bars. `percent` sets the length, `text` is what the reader sees. */
defineProps({
    items: { type: Array, required: true }, // [{ label, text, percent }]
});
</script>

<template>
    <ol class="space-y-4">
        <li v-for="item in items" :key="item.label">
            <div class="flex items-baseline justify-between gap-4 text-sm">
                <span class="font-medium text-gray-900">{{ item.label }}</span>
                <span class="text-right text-gray-600">{{ item.text }}</span>
            </div>
            <div class="mt-1.5 h-3 rounded bg-gray-100" aria-hidden="true">
                <div class="h-full rounded bg-indigo-600" :style="{ width: `${item.percent}%` }" />
            </div>
        </li>
    </ol>
</template>

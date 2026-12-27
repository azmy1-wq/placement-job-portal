<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>

<template>
    <div
        class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center"
    >
        <p class="font-medium text-gray-900">{{ title }}</p>
        <p v-if="description" class="mx-auto mt-1 max-w-md text-sm text-gray-600">
            {{ description }}
        </p>
        <div v-if="$slots.default" class="mt-4">
            <slot />
        </div>
    </div>
</template>

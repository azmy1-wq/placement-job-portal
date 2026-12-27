<script setup>
defineProps({ title: { type: String, default: '' } });
</script>

<template>
    <section class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
        <h2 v-if="title" class="mb-4 text-lg font-medium text-gray-900">
            {{ title }}
        </h2>
        <slot />
    </section>
</template>

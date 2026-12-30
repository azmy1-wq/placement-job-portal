<script setup>
defineProps({ title: { type: String, default: '' } });
</script>

<template>
    <section class="bg-white p-6 shadow-sm sm:rounded-lg">
        <h3 v-if="title" class="mb-4 text-lg font-medium text-gray-900">
            {{ title }}
        </h3>
        <slot />
    </section>
</template>

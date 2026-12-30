<script setup>
defineProps({
    /** Pass `form.processing`: it blocks a second submit and shows a spinner. */
    processing: { type: Boolean, default: false },
});
</script>

<template>
    <button
        :disabled="processing"
        :aria-busy="processing"
        class="inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition duration-150 ease-in-out hover:bg-gray-700 focus:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:bg-gray-900 disabled:cursor-not-allowed disabled:opacity-60"
    >
        <span
            v-if="processing"
            class="me-2 h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent motion-reduce:animate-none"
            aria-hidden="true"
        />
        <slot />
    </button>
</template>

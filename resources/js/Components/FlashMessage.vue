<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const page = usePage();
const dismissed = ref([]);

const banners = computed(() =>
    [
        { type: 'success', classes: 'bg-green-50 text-green-800 ring-green-600/20' },
        { type: 'error', classes: 'bg-red-50 text-red-800 ring-red-600/20' },
    ].filter(
        ({ type }) => page.props.flash[type] && !dismissed.value.includes(type),
    ),
);

// Every visit brings a new flash object, so the same message can show again.
watch(
    () => page.props.flash,
    () => (dismissed.value = []),
);
</script>

<template>
    <div>
        <div
            v-for="{ type, classes } in banners"
            :key="type"
            :role="type === 'error' ? 'alert' : 'status'"
            class="mt-6 flex items-start justify-between gap-4 rounded-lg p-4 text-sm ring-1 ring-inset"
            :class="classes"
        >
            <p>{{ page.props.flash[type] }}</p>
            <button
                type="button"
                class="-m-2 rounded-md p-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-current"
                @click="dismissed.push(type)"
            >
                <span class="sr-only">Dismiss message</span>
                <AppIcon name="close" />
            </button>
        </div>
    </div>
</template>

<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { usePage } from '@inertiajs/vue3';
import { onUnmounted, ref, watch } from 'vue';

/** A short confirmation. The page itself must show the new state too, because this one goes away. */
const DURATION = 7000;

const page = usePage();
const message = ref(null);
let timer = null;

const stopTimer = () => clearTimeout(timer);

const startTimer = () => {
    stopTimer();
    timer = setTimeout(() => (message.value = null), DURATION);
};

watch(
    () => page.props.flash,
    ({ toast }) => {
        if (toast) {
            message.value = toast;
            startTimer();
        }
    },
    { immediate: true },
);

onUnmounted(stopTimer);
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-0 bottom-0 z-40 p-4 sm:flex sm:justify-end sm:p-6"
        role="status"
    >
        <Transition
            enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
            enter-from-class="translate-y-4 opacity-0"
            leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
            leave-to-class="opacity-0"
        >
            <div
                v-if="message"
                class="pointer-events-auto flex w-full items-start gap-3 rounded-lg bg-gray-900 p-4 text-sm text-white shadow-lg sm:max-w-sm"
                @mouseenter="stopTimer"
                @mouseleave="startTimer"
                @focusin="stopTimer"
                @focusout="startTimer"
            >
                <AppIcon name="check" class="text-green-400" />
                <p class="min-w-0 flex-1 break-words">{{ message }}</p>
                <button
                    type="button"
                    class="-m-2 rounded-md p-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    @click="message = null"
                >
                    <span class="sr-only">Dismiss notification</span>
                    <AppIcon name="close" />
                </button>
            </div>
        </Transition>
    </div>
</template>

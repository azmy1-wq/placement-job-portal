<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

defineOptions({ inheritAttrs: false });

defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    error: { type: String, default: '' },
    as: { type: String, default: 'input' },
});

const model = defineModel({ type: [String, Number], default: '' });

const fieldClass =
    'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
</script>

<template>
    <div>
        <InputLabel :for="id" :value="label" />

        <textarea
            v-if="as === 'textarea'"
            :id="id"
            v-model="model"
            rows="4"
            :class="fieldClass"
            v-bind="$attrs"
        />
        <select
            v-else-if="as === 'select'"
            :id="id"
            v-model="model"
            :class="fieldClass"
            v-bind="$attrs"
        >
            <slot />
        </select>
        <TextInput
            v-else
            :id="id"
            v-model="model"
            class="mt-1 block w-full"
            v-bind="$attrs"
        />

        <InputError class="mt-2" :message="error" />
    </div>
</template>

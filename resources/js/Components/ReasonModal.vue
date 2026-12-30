<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import FormField from '@/Components/FormField.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

/** Asks an admin for a reason, then sends it. Open while `url` is set. */
const props = defineProps({
    url: { type: String, default: null },
    title: { type: String, required: true },
    action: { type: String, required: true },
});

const emit = defineEmits(['close']);
const form = useForm({ reason: '' });

watch(
    () => props.url,
    (url) => {
        if (url) {
            form.reset();
            form.clearErrors();
        }
    },
);

const submit = () => form.patch(props.url, { preserveScroll: true, onSuccess: () => emit('close') });
</script>

<template>
    <Modal :show="url !== null" max-width="lg" aria-labelledby="reason-title" @close="emit('close')">
        <form class="p-4 sm:p-6" @submit.prevent="submit">
            <h2 id="reason-title" class="break-words text-lg font-semibold text-gray-900">{{ title }}</h2>
            <FormField
                id="reason"
                v-model="form.reason"
                as="textarea"
                class="mt-4"
                label="Reason, kept in the activity log"
                required
                maxlength="500"
                :error="form.errors.reason"
            />
            <div class="mt-6 flex justify-end gap-3">
                <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
                <DangerButton type="submit" :disabled="form.processing">{{ action }}</DangerButton>
            </div>
        </form>
    </Modal>
</template>

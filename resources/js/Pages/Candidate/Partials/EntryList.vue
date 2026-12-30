<script setup>
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

/** Education and experience work the same way and differ only by their fields. */
const props = defineProps({
    title: { type: String, required: true },
    resource: { type: String, required: true },
    fields: { type: Array, required: true },
    entries: { type: Array, required: true },
    summary: { type: Function, required: true },
});

const blank = () =>
    Object.fromEntries(props.fields.map((field) => [field.name, '']));

const editing = ref(null);
const form = useForm(blank());

const start = (entry) => {
    editing.value = entry?.id ?? null;
    form.clearErrors();
    props.fields.forEach(({ name }) => (form[name] = entry?.[name] ?? ''));
};

const submit = () => {
    const options = { preserveScroll: true, onSuccess: () => start(null) };

    return editing.value
        ? form.put(route(`candidate.${props.resource}.update`, editing.value), options)
        : form.post(route(`candidate.${props.resource}.store`), options);
};

const remove = (entry) =>
    router.delete(route(`candidate.${props.resource}.destroy`, entry.id), {
        preserveScroll: true,
        onSuccess: () => editing.value === entry.id && start(null),
    });
</script>

<template>
    <PageCard :title="title">
        <ul class="mb-4 divide-y divide-gray-200">
            <li v-for="entry in entries" :key="entry.id" class="flex justify-between gap-4 py-3 text-sm">
                <span>{{ summary(entry) }}</span>
                <span class="flex shrink-0 gap-4">
                    <button type="button" class="text-indigo-600" @click="start(entry)">Edit</button>
                    <button type="button" class="text-red-600" @click="remove(entry)">Remove</button>
                </span>
            </li>
        </ul>

        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <FormField
                v-for="field in fields"
                :id="`${resource}-${field.name}`"
                :key="field.name"
                v-model="form[field.name]"
                :label="field.label"
                :type="field.type ?? 'text'"
                :required="field.required"
                :error="form.errors[field.name]"
            />
            <div class="flex gap-4 sm:col-span-2">
                <PrimaryButton :processing="form.processing">{{ editing ? 'Save' : 'Add' }}</PrimaryButton>
                <SecondaryButton v-if="editing" @click="start(null)">Cancel</SecondaryButton>
            </div>
        </form>
    </PageCard>
</template>

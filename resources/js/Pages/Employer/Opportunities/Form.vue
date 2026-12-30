<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import FormField from '@/Components/FormField.vue';
import InputError from '@/Components/InputError.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    opportunity: { type: Object, default: null },
    types: { type: Array, required: true },
    workModes: { type: Array, required: true },
    skills: { type: Array, required: true },
});

/** The date input works in local time, while the server stores UTC. */
const toLocalInput = (iso) => {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);

    return new Date(date.getTime() - date.getTimezoneOffset() * 60000)
        .toISOString()
        .slice(0, 16);
};

const form = useForm({
    title: props.opportunity?.title ?? '',
    description: props.opportunity?.description ?? '',
    type: props.opportunity?.type ?? props.types[0],
    work_mode: props.opportunity?.work_mode ?? props.workModes[0],
    city: props.opportunity?.city ?? '',
    min_years_experience: props.opportunity?.min_years_experience ?? 0,
    salary_min: props.opportunity?.salary_min ?? '',
    salary_max: props.opportunity?.salary_max ?? '',
    currency: props.opportunity?.currency ?? '',
    deadline_at: toLocalInput(props.opportunity?.deadline_at),
    skills: (props.opportunity?.skills ?? []).map(({ id, is_required }) => ({
        id,
        is_required,
    })),
});

const find = (id) => form.skills.find((skill) => skill.id === id);

const toggle = (id) => {
    form.skills = find(id)
        ? form.skills.filter((skill) => skill.id !== id)
        : [...form.skills, { id, is_required: true }];
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        deadline_at: data.deadline_at
            ? new Date(data.deadline_at).toISOString()
            : null,
    }));

    return props.opportunity
        ? form.put(route('employer.opportunities.update', props.opportunity.id))
        : form.post(route('employer.opportunities.store'));
};
</script>

<template>
    <Head title="Opportunity" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">
                Opportunity
            </h1>
        </template>

        <div class="mx-auto max-w-3xl py-12">
            <PageCard>
                <p v-if="opportunity?.status === 'published'" class="mb-4 text-sm text-gray-600">
                    This opportunity is online. If you change it, it goes offline until an admin approves the new version.
                </p>
                <form class="space-y-4" @submit.prevent="submit">
                    <FormField id="title" v-model="form.title" label="Title" :error="form.errors.title" required />
                    <FormField id="description" v-model="form.description" as="textarea" label="Description" :error="form.errors.description" required />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField id="type" v-model="form.type" as="select" label="Type" :error="form.errors.type">
                            <option v-for="type in types" :key="type" :value="type">{{ label(type) }}</option>
                        </FormField>
                        <FormField id="work_mode" v-model="form.work_mode" as="select" label="Work mode" :error="form.errors.work_mode">
                            <option v-for="mode in workModes" :key="mode" :value="mode">{{ label(mode) }}</option>
                        </FormField>
                        <FormField id="city" v-model="form.city" label="City" :error="form.errors.city" />
                        <FormField id="min_years_experience" v-model="form.min_years_experience" type="number" min="0" label="Minimum years of experience" :error="form.errors.min_years_experience" />
                        <FormField id="salary_min" v-model="form.salary_min" type="number" min="0" label="Minimum salary" :error="form.errors.salary_min" />
                        <FormField id="salary_max" v-model="form.salary_max" type="number" min="0" label="Maximum salary" :error="form.errors.salary_max" />
                        <FormField id="currency" v-model="form.currency" maxlength="3" label="Currency (for example EUR)" :error="form.errors.currency" />
                        <FormField id="deadline_at" v-model="form.deadline_at" type="datetime-local" label="Deadline" :error="form.errors.deadline_at" />
                    </div>

                    <fieldset>
                        <legend class="text-sm font-medium text-gray-700">Skills</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            <div v-for="skill in skills" :key="skill.id" class="flex items-center gap-3 text-sm text-gray-700">
                                <label class="flex items-center gap-2">
                                    <Checkbox :checked="!!find(skill.id)" @update:checked="toggle(skill.id)" />
                                    {{ skill.name }}
                                </label>
                                <label v-if="find(skill.id)" class="flex items-center gap-2 text-gray-500">
                                    <Checkbox v-model:checked="find(skill.id).is_required" />
                                    required
                                </label>
                            </div>
                        </div>
                        <InputError class="mt-2" :message="form.errors.skills" />
                    </fieldset>

                    <PrimaryButton :processing="form.processing">Save</PrimaryButton>
                </form>
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({ company: { type: Object, default: null } });

const form = useForm({
    name: props.company?.name ?? '',
    industry: props.company?.industry ?? '',
    website: props.company?.website ?? '',
    city: props.company?.city ?? '',
    description: props.company?.description ?? '',
});

const submit = () =>
    props.company
        ? form.put(route('employer.companies.update', props.company.id))
        : form.post(route('employer.companies.store'));

const destroy = () =>
    router.delete(route('employer.companies.destroy', props.company.id), {
        onSuccess: () => {
            form.defaults({
                name: '',
                industry: '',
                website: '',
                city: '',
                description: '',
            });
            form.reset();
        },
    });
</script>

<template>
    <Head title="My company" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">
                My company
            </h1>
        </template>

        <div class="mx-auto max-w-3xl py-12">
            <PageCard>
                <p v-if="company" class="mb-4 text-sm text-gray-600">
                    Verification: {{ label(company.verification_status) }}.
                    Changing the name or website sends the company back to
                    verification.
                </p>

                <form class="space-y-4" @submit.prevent="submit">
                    <FormField id="name" v-model="form.name" label="Name" :error="form.errors.name" required />
                    <FormField id="industry" v-model="form.industry" label="Industry" :error="form.errors.industry" />
                    <FormField id="website" v-model="form.website" label="Website" type="url" :error="form.errors.website" />
                    <FormField id="city" v-model="form.city" label="City" :error="form.errors.city" />
                    <FormField id="description" v-model="form.description" as="textarea" label="Description" :error="form.errors.description" />

                    <div class="flex gap-4">
                        <PrimaryButton :processing="form.processing">Save</PrimaryButton>
                        <DangerButton v-if="company" type="button" @click="destroy">Delete</DangerButton>
                    </div>
                </form>
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>

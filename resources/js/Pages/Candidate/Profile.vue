<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import DangerButton from '@/Components/DangerButton.vue';
import FormField from '@/Components/FormField.vue';
import InputError from '@/Components/InputError.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import EntryList from './Partials/EntryList.vue';

const props = defineProps({
    profile: { type: Object, default: null },
    skills: { type: Array, required: true },
});

const form = useForm({
    headline: props.profile?.headline ?? '',
    bio: props.profile?.bio ?? '',
    phone: props.profile?.phone ?? '',
    city: props.profile?.city ?? '',
    years_experience: props.profile?.years_experience ?? 0,
    is_searchable: props.profile?.is_searchable ?? false,
});

const saveProfile = () =>
    props.profile
        ? form.put(route('candidate.profile.update'))
        : form.post(route('candidate.profile.store'));

const skillForm = useForm({
    skills: (props.profile?.skills ?? []).map((skill) => ({
        id: skill.id,
        proficiency: skill.pivot.proficiency,
    })),
});

const newSkill = ref('');

const skillName = (id) => props.skills.find((skill) => skill.id === id)?.name;

const availableSkills = computed(() =>
    props.skills.filter(
        ({ id }) => !skillForm.skills.some((skill) => skill.id === id),
    ),
);

const addSkill = () => {
    if (newSkill.value) {
        skillForm.skills.push({ id: newSkill.value, proficiency: 3 });
        newSkill.value = '';
    }
};

const educationFields = [
    { name: 'institution', label: 'Institution', required: true },
    { name: 'degree', label: 'Degree', required: true },
    { name: 'field_of_study', label: 'Field of study' },
    { name: 'start_year', label: 'Start year', type: 'number', required: true },
    { name: 'end_year', label: 'End year', type: 'number' },
];

const experienceFields = [
    { name: 'job_title', label: 'Job title', required: true },
    { name: 'company_name', label: 'Company', required: true },
    { name: 'start_date', label: 'Start date', type: 'date', required: true },
    { name: 'end_date', label: 'End date', type: 'date' },
    { name: 'description', label: 'Description' },
];
</script>

<template>
    <Head title="My profile" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">
                My profile
            </h1>
        </template>

        <div class="mx-auto max-w-3xl space-y-6 py-12">
            <PageCard title="About me">
                <form class="space-y-4" @submit.prevent="saveProfile">
                    <FormField id="headline" v-model="form.headline" label="Headline" :error="form.errors.headline" required />
                    <FormField id="bio" v-model="form.bio" as="textarea" label="Bio" :error="form.errors.bio" />
                    <FormField id="phone" v-model="form.phone" label="Phone" :error="form.errors.phone" />
                    <FormField id="city" v-model="form.city" label="City" :error="form.errors.city" />
                    <FormField id="years_experience" v-model="form.years_experience" type="number" min="0" label="Years of experience" :error="form.errors.years_experience" />
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <Checkbox v-model:checked="form.is_searchable" />
                        Let employers find my profile
                    </label>
                    <div class="flex gap-4">
                        <PrimaryButton :processing="form.processing">Save</PrimaryButton>
                        <DangerButton v-if="profile" type="button" @click="router.delete(route('candidate.profile.destroy'))">
                            Delete
                        </DangerButton>
                    </div>
                </form>
            </PageCard>

            <template v-if="profile">
                <PageCard title="Skills">
                    <form class="space-y-4" @submit.prevent="skillForm.put(route('candidate.skills.update'), { preserveScroll: true })">
                        <div v-for="(skill, index) in skillForm.skills" :key="skill.id" class="flex items-center justify-between gap-4 text-sm">
                            <span>{{ skillName(skill.id) }}</span>
                            <span class="flex items-center gap-4">
                                <label class="flex items-center gap-2">
                                    Level (1 to 5)
                                    <input v-model.number="skill.proficiency" type="number" min="1" max="5" required class="w-20 rounded-md border-gray-300" />
                                </label>
                                <button type="button" class="text-red-600" @click="skillForm.skills.splice(index, 1)">Remove</button>
                            </span>
                        </div>
                        <FormField id="new_skill" v-model="newSkill" as="select" label="Add a skill" @change="addSkill">
                            <option value="">Choose a skill</option>
                            <option v-for="skill in availableSkills" :key="skill.id" :value="skill.id">{{ skill.name }}</option>
                        </FormField>
                        <InputError :message="Object.values(skillForm.errors)[0]" />
                        <PrimaryButton :processing="skillForm.processing">Save skills</PrimaryButton>
                    </form>
                </PageCard>

                <EntryList
                    title="Education"
                    resource="educations"
                    :fields="educationFields"
                    :entries="profile.educations"
                    :summary="(entry) => `${entry.degree}, ${entry.institution} (${entry.start_year} to ${entry.end_year ?? 'now'})`"
                />
                <EntryList
                    title="Experience"
                    resource="experiences"
                    :fields="experienceFields"
                    :entries="profile.experiences"
                    :summary="(entry) => `${entry.job_title}, ${entry.company_name} (${entry.start_date} to ${entry.end_date ?? 'now'})`"
                />
            </template>
        </div>
    </AuthenticatedLayout>
</template>

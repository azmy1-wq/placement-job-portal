<script setup>
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ skills: { type: Array, required: true } });

const addForm = useForm({ name: '' });
const renameForm = useForm({ name: '' });

/** Id of the skill being renamed. */
const renaming = ref(null);

const add = () => addForm.post(route('admin.skills.store'), { preserveScroll: true, onSuccess: () => addForm.reset() });

const startRename = (skill) => {
    renaming.value = skill.id;
    renameForm.name = skill.name;
    renameForm.clearErrors();
};

const rename = () =>
    renameForm.put(route('admin.skills.update', renaming.value), {
        preserveScroll: true,
        onSuccess: () => (renaming.value = null),
    });
</script>

<template>
    <Head title="Skills" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Skills</h1>
            <p class="mt-1 text-sm text-gray-600">Candidates and employers choose from this list.</p>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <form class="flex flex-wrap items-end gap-4" @submit.prevent="add">
                    <FormField id="new-skill" v-model="addForm.name" label="New skill" required maxlength="80" :error="addForm.errors.name" />
                    <PrimaryButton type="submit" :processing="addForm.processing">Add</PrimaryButton>
                </form>

                <ul class="mt-6 divide-y divide-gray-200 text-sm">
                    <li v-for="skill in skills" :key="skill.id" class="py-3">
                        <form v-if="renaming === skill.id" class="flex flex-wrap items-end gap-4" @submit.prevent="rename">
                            <FormField id="rename" v-model="renameForm.name" :label="`New name for ${skill.name}`" required maxlength="80" :error="renameForm.errors.name" />
                            <PrimaryButton type="submit" :processing="renameForm.processing">Save</PrimaryButton>
                            <button type="button" class="py-2 font-medium text-gray-700 hover:underline" @click="renaming = null">Cancel</button>
                        </form>
                        <div v-else class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0 break-words">
                                <p class="font-medium text-gray-900">{{ skill.name }}</p>
                                <p class="text-gray-600">
                                    {{ skill.candidate_profiles_count }} profiles, {{ skill.opportunities_count }} opportunities
                                </p>
                            </div>
                            <div class="flex gap-4 font-medium">
                                <button type="button" class="py-2 text-indigo-600 hover:underline" @click="startRename(skill)">
                                    Rename<span class="sr-only"> {{ skill.name }}</span>
                                </button>
                                <Link
                                    v-if="!skill.candidate_profiles_count && !skill.opportunities_count"
                                    :href="route('admin.skills.destroy', skill.id)"
                                    method="delete"
                                    as="button"
                                    preserve-scroll
                                    class="py-2 text-red-700 hover:underline"
                                >
                                    Delete<span class="sr-only"> {{ skill.name }}</span>
                                </Link>
                            </div>
                        </div>
                    </li>
                </ul>
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, required: true },
    roles: { type: Array, required: true },
});

const form = reactive({ q: props.filters.q, role: props.filters.role ?? '' });

const search = () =>
    router.get(route('admin.users.index'), Object.fromEntries(Object.entries(form).filter(([, value]) => value)));
</script>

<template>
    <Head title="Users" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Users</h1>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <form class="grid items-end gap-4 sm:grid-cols-3" @submit.prevent="search">
                    <FormField id="q" v-model="form.q" label="Name or email" maxlength="100" />
                    <FormField id="role" v-model="form.role" as="select" label="Role">
                        <option value="">All roles</option>
                        <option v-for="role in roles" :key="role" :value="role">{{ label(role) }}</option>
                    </FormField>
                    <div><PrimaryButton type="submit">Search</PrimaryButton></div>
                </form>

                <ul v-if="users.data.length" class="mt-4 divide-y divide-gray-200 text-sm">
                    <li
                        v-for="user in users.data"
                        :key="user.id"
                        class="flex flex-wrap items-center justify-between gap-2 py-3"
                    >
                        <div class="min-w-0 break-words">
                            <Link :href="route('admin.users.show', user.id)" class="font-medium text-indigo-600 hover:underline">
                                {{ user.name }}
                            </Link>
                            <p class="text-gray-600">{{ user.email }}</p>
                        </div>
                        <p :class="user.status === 'suspended' ? 'font-medium text-red-700' : 'text-gray-600'">
                            {{ label(user.role) }}, {{ user.status }}
                        </p>
                    </li>
                </ul>
                <EmptyState v-else class="mt-4" title="No account matches" />
                <Pagination :links="users.links" :meta="users.meta" />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>

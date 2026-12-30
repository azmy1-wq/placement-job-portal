<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import PrimaryLink from '@/Components/PrimaryLink.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useCountdown } from '@/Composables/useCountdown';
import { formatDate } from '@/Composables/useFormat';
import { Link, router } from '@inertiajs/vue3';

const props = defineProps({
    opportunity: { type: Object, required: true },
    apply: { type: Object, required: true },
});

defineEmits(['open']);

// The server decides when the offer closes, because the visitor's clock may be wrong.
const { remaining, text, isUrgent } = useCountdown(props.opportunity.deadline_at, () =>
    router.reload({ only: ['opportunity', 'apply'] }),
);

const buttonClass =
    'flex min-h-11 w-full items-center justify-center gap-2 rounded-md px-4 text-sm font-semibold';
</script>

<template>
    <section class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-6" aria-labelledby="apply-heading">
        <h2 id="apply-heading" class="sr-only">Application</h2>

        <div v-if="opportunity.deadline_at" class="mb-4 text-sm">
            <p
                v-if="apply.state !== 'closed' && remaining > 0"
                class="flex items-center gap-1.5 font-medium"
                :class="isUrgent ? 'text-red-700' : 'text-gray-900'"
                role="timer"
            >
                <AppIcon name="clock" />
                {{ text }} left
            </p>
            <p class="mt-1 text-gray-600">
                Deadline:
                <time :datetime="opportunity.deadline_at">
                    {{ new Date(opportunity.deadline_at).toLocaleString('en', { dateStyle: 'medium', timeStyle: 'short' }) }}
                </time>
            </p>
        </div>

        <template v-if="apply.state === 'applied'">
            <p :class="buttonClass" class="bg-green-50 text-green-800">
                <AppIcon name="check" />
                Already Applied
            </p>
            <p class="mt-3 flex flex-wrap items-center gap-2 text-sm text-gray-600">
                Sent on {{ formatDate(apply.application.applied_at) }}
                <StatusBadge :status="apply.application.status" />
            </p>
        </template>

        <template v-else-if="apply.state === 'closed'">
            <p :class="buttonClass" class="bg-gray-100 text-gray-700">Closed / Expired</p>
            <p class="mt-3 text-sm text-gray-600">
                This role no longer accepts applications.
                <Link :href="route('opportunities.index')" class="font-medium text-indigo-600 hover:underline">
                    See open roles
                </Link>
            </p>
        </template>

        <template v-else-if="apply.state === 'open'">
            <button
                type="button"
                :class="buttonClass"
                class="bg-indigo-600 text-white hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
                @click="$emit('open')"
            >
                Apply Now
            </button>
            <p v-if="apply.application" class="mt-3 text-sm text-gray-600">
                You withdrew your last application. You can apply again.
            </p>
        </template>

        <template v-else-if="apply.state === 'needs_login'">
            <PrimaryLink :href="route('opportunities.apply', opportunity.slug)" class="min-h-11 w-full">
                Apply Now
            </PrimaryLink>
            <p class="mt-3 text-sm text-gray-600">
                {{ $page.props.auth.user ? 'You will confirm your email first.' : 'You will log in first.' }}
            </p>
        </template>

        <template v-else-if="apply.state === 'needs_profile'">
            <PrimaryLink :href="route('candidate.profile.show')" class="min-h-11 w-full">
                Create my profile
            </PrimaryLink>
            <p class="mt-3 text-sm text-gray-600">You need a candidate profile before you can apply.</p>
        </template>

        <p v-else class="text-sm text-gray-600">Only candidate accounts can apply.</p>
    </section>
</template>

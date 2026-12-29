<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import FormField from '@/Components/FormField.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    show: { type: Boolean, required: true },
    opportunity: { type: Object, required: true },
    coverLetterMax: { type: Number, required: true },
    resumeMaxKb: { type: Number, required: true },
});

const emit = defineEmits(['close']);

// Kept outside the modal's slot, so closing it by mistake does not lose the letter.
const form = useForm({ cover_letter: '', resume: null });
const fileInput = ref();

const maxSize = `${Math.floor((props.resumeMaxKb / 1024) * 10) / 10} MB`;

const formatSize = (bytes) =>
    bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / 1024 / 1024).toFixed(1)} MB`;

/** How each accepted file starts, whatever its name says. A DOCX is a ZIP archive. */
const signatures = { pdf: '%PDF', docx: 'PK\x03\x04' };

/** The same rules as the server, which checks again and looks further into the file. */
const resumeProblem = async (file) => {
    const signature = signatures[file.name.split('.').pop().toLowerCase()];

    if (!signature) {
        return 'The resume must be a PDF or DOCX file.';
    }

    if (file.size > props.resumeMaxKb * 1024) {
        return `The resume must be ${maxSize} or smaller.`;
    }

    return (await file.slice(0, 4).text()) === signature
        ? null
        : 'The content of the resume does not match its extension.';
};

const chooseResume = async (event) => {
    const [file] = event.target.files;
    // Emptied, so choosing the same file again after an error still triggers a change.
    event.target.value = '';

    if (!file) {
        return;
    }

    const problem = await resumeProblem(file);

    form.clearErrors('resume');
    form.resume = problem ? null : file;

    if (problem) {
        form.setError('resume', problem);
    }
};

const removeResume = () => {
    form.resume = null;
    form.clearErrors('resume');
    fileInput.value.focus();
};

const submit = () => {
    if (form.processing) {
        return;
    }

    if (!form.cover_letter.trim()) {
        form.setError('cover_letter', 'Write a short cover letter.');
        document.getElementById('cover_letter').focus();

        return;
    }

    form.post(route('opportunities.applications.store', props.opportunity.slug), {
        preserveScroll: 'errors',
        onSuccess: () => emit('close'),
    });
};

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};
</script>

<template>
    <Modal :show="show" max-width="lg" aria-labelledby="apply-title" @close="close">
        <form class="p-4 sm:p-6" novalidate @submit.prevent="submit">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <h2 id="apply-title" class="text-lg font-semibold text-gray-900">Apply for this role</h2>
                    <p class="break-words text-sm text-gray-600">
                        {{ opportunity.title }}, {{ opportunity.company.name }}
                    </p>
                </div>
                <button
                    type="button"
                    class="-m-2 rounded-md p-2.5 text-gray-600 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    @click="close"
                >
                    <span class="sr-only">Close</span>
                    <AppIcon name="close" />
                </button>
            </div>

            <div class="mt-5">
                <FormField
                    id="cover_letter"
                    v-model="form.cover_letter"
                    as="textarea"
                    label="Cover letter"
                    rows="8"
                    required
                    :maxlength="coverLetterMax"
                    placeholder="Why does this role suit you?"
                    :error="form.errors.cover_letter"
                    :aria-invalid="Boolean(form.errors.cover_letter)"
                    aria-describedby="cover_letter_count"
                    @input="form.clearErrors('cover_letter')"
                />
                <p id="cover_letter_count" class="mt-1 text-right text-xs text-gray-600">
                    {{ form.cover_letter.length }} / {{ coverLetterMax }} characters
                </p>
            </div>

            <div class="mt-4">
                <InputLabel for="resume" value="Resume (optional)" />
                <div class="mt-1 rounded-md border border-dashed border-gray-300 p-3">
                    <div v-if="form.resume" class="mb-3 flex items-center justify-between gap-3 text-sm">
                        <p class="min-w-0 truncate text-gray-900">
                            {{ form.resume.name }}
                            <span class="text-gray-600">({{ formatSize(form.resume.size) }})</span>
                        </p>
                        <button
                            type="button"
                            class="shrink-0 rounded px-1 py-1.5 font-medium text-indigo-600 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                            @click="removeResume"
                        >
                            Remove<span class="sr-only"> the resume</span>
                        </button>
                    </div>
                    <input
                        id="resume"
                        ref="fileInput"
                        type="file"
                        accept=".pdf,.docx"
                        class="block w-full text-sm text-transparent file:me-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                        aria-describedby="resume_help"
                        :aria-invalid="Boolean(form.errors.resume)"
                        @change="chooseResume"
                    />
                    <p id="resume_help" class="mt-2 text-xs text-gray-600">PDF or DOCX, {{ maxSize }} at most.</p>
                </div>
                <InputError class="mt-2" :message="form.errors.resume" role="alert" />
            </div>

            <div
                v-if="form.progress"
                class="mt-4 h-1.5 overflow-hidden rounded-full bg-gray-200"
                role="progressbar"
                aria-label="Upload progress"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-valuenow="form.progress.percentage"
            >
                <div class="h-full bg-indigo-600" :style="{ width: `${form.progress.percentage}%` }" />
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <SecondaryButton class="min-h-11 justify-center" :disabled="form.processing" @click="close">
                    Cancel
                </SecondaryButton>
                <PrimaryButton class="min-h-11 justify-center" :processing="form.processing">
                    {{ form.processing ? 'Sending…' : 'Send application' }}
                </PrimaryButton>
            </div>
        </form>
    </Modal>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import AmbientBackdrop from '@/Components/AmbientBackdrop.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { ITEM_STATUS, fileSize, timeAgo } from '@/Support/format';

const props = defineProps({
    workspace: { type: Object, required: true },
    client: { type: Object, required: true },
    items: { type: Array, required: true },
    progress: { type: Object, required: true },
    uploads: { type: Object, required: true },
    contact: { type: Object, default: null },
    preview: { type: Object, default: null },
});

const page = usePage();

/** Per-item upload state: { [itemId]: { progress, error } } */
const uploadState = reactive({});
const activeUpload = ref(null);
const dragOver = ref(null);
const flash = ref(null);

watch(
    () => page.props.flash?.success,
    (message) => {
        if (!message) return;
        flash.value = message;
        setTimeout(() => (flash.value = null), 5000);
    },
    { immediate: true },
);

const percent = computed(() =>
    props.progress.required_total
        ? Math.round((props.progress.required_done / props.progress.required_total) * 100)
        : 100,
);

const headline = computed(() => {
    switch (props.client.stage) {
        case 'approved':
        case 'live':
            return { title: 'All done, thank you!', body: 'Every document has been verified. There is nothing else you need to do.' };
        case 'under_review':
            return props.progress.rejected
                ? { title: 'A document needs another look', body: 'Please re-upload the items marked below.' }
                : { title: "Thanks, we're reviewing your documents", body: "We'll be in touch if anything needs to change. You can still replace a file below." };
        default:
            return props.progress.rejected
                ? { title: 'A document needs another look', body: 'Please re-upload the items marked below.' }
                : { title: `Hi ${props.client.name.split(' ')[0]}, let's get you onboarded`, body: 'Upload each document below. You can come back to this page any time using the same link.' };
    }
});

const maxMb = computed(() => Math.round(props.uploads.max_kilobytes / 1024));

function validate(file) {
    const extension = file.name.split('.').pop()?.toLowerCase();

    if (!props.uploads.extensions.includes(extension)) {
        return `That file type isn't accepted. Please upload one of: ${props.uploads.extensions.join(', ')}.`;
    }
    if (file.size > props.uploads.max_kilobytes * 1024) {
        return `That file is ${fileSize(file.size)}. The limit is ${maxMb.value} MB.`;
    }

    return null;
}

function upload(item, file) {
    if (!file || activeUpload.value) return;

    const error = validate(file);
    uploadState[item.id] = { progress: 0, error };
    if (error) return;

    activeUpload.value = item.id;

    router.post(
        item.upload_url,
        { file },
        {
            forceFormData: true,
            preserveScroll: true,
            onProgress: (event) => {
                uploadState[item.id].progress = event?.percentage ?? 0;
            },
            onError: (errors) => {
                uploadState[item.id].error = errors.file ?? Object.values(errors)[0] ?? 'Upload failed. Please try again.';
            },
            onSuccess: () => {
                delete uploadState[item.id];
            },
            onFinish: () => {
                activeUpload.value = null;
            },
        },
    );
}

function onFileInput(item, event) {
    upload(item, event.target.files?.[0]);
    event.target.value = '';
}

function onDrop(item, event) {
    dragOver.value = null;
    if (!item.can_upload) return;
    upload(item, event.dataTransfer.files?.[0]);
}

function actionLabel(item) {
    if (item.status === 'rejected') return 'Upload a new version';
    if (item.document) return 'Replace file';

    return 'Choose file';
}
</script>

<template>
    <Head :title="`Documents for ${workspace.name}`">
        <meta name="robots" content="noindex, nofollow" />
        <meta name="referrer" content="same-origin" />
    </Head>

    <div class="relative isolate min-h-screen">
        <AmbientBackdrop />
        <header class="glass sticky top-0 z-20 !rounded-none">
            <div class="mx-auto flex max-w-2xl items-center gap-3 px-4 py-4">
                <ApplicationLogo class="h-8 w-8 fill-current text-indigo-600" />
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-gray-900">{{ workspace.name }}</p>
                    <p class="truncate text-xs text-gray-500">Secure document portal<span v-if="client.company_name"> · {{ client.company_name }}</span></p>
                </div>
                <ThemeToggle class="ms-auto" />
            </div>
        </header>

        <div v-if="preview" class="bg-amber-100 text-amber-900">
            <div class="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-2 px-4 py-2 text-sm">
                <span>
                    <strong>Preview:</strong> this is exactly what {{ client.name }} sees. Your visit isn't recorded as theirs,
                    and anything you upload here is logged under your name.
                </span>
                <a :href="preview.board_url" class="font-semibold underline">Back to board</a>
            </div>
        </div>

        <main class="mx-auto max-w-2xl px-4 pb-16 pt-6">
            <!-- Flash -->
            <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
                <div v-if="flash" class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20" role="status">
                    {{ flash }}
                </div>
            </Transition>

            <!-- Summary -->
            <section class="glass rounded-3xl p-5 sm:p-6">
                <h1 class="font-display text-4xl leading-tight text-fg sm:text-5xl">{{ headline.title }}</h1>
                <p class="mt-1 text-sm text-gray-600">{{ headline.body }}</p>

                <div v-if="progress.required_total" class="mt-5">
                    <div class="flex justify-between text-xs font-medium text-gray-600">
                        <span>{{ progress.required_done }} of {{ progress.required_total }} required documents</span>
                        <span>{{ percent }}%</span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-gray-100">
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="percent === 100 ? 'bg-emerald-500' : 'bg-indigo-500'"
                            :style="{ width: `${percent}%` }"
                        />
                    </div>
                </div>
            </section>

            <!-- Checklist -->
            <ul class="mt-6 space-y-4">
                <li
                    v-for="item in items"
                    :key="item.id"
                    class="glass rounded-3xl p-5 ring-1 transition"
                    :class="[
                        item.status === 'rejected' ? 'ring-rose-300' : 'ring-gray-200',
                        dragOver === item.id ? 'ring-2 ring-indigo-400' : '',
                    ]"
                    @dragover.prevent="item.can_upload && (dragOver = item.id)"
                    @dragleave="dragOver = null"
                    @drop.prevent="onDrop(item, $event)"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-medium text-gray-900">
                                {{ item.title }}
                                <span v-if="!item.is_required" class="ml-1 text-xs font-normal text-gray-400">(optional)</span>
                            </h2>
                            <p v-if="item.description" class="mt-0.5 text-sm text-gray-500">{{ item.description }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset" :class="ITEM_STATUS[item.status].classes">
                            {{ ITEM_STATUS[item.status].label }}
                        </span>
                    </div>

                    <!-- Rejection note -->
                    <div v-if="item.status === 'rejected'" class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">
                        <p class="font-medium">What needs to change</p>
                        <p class="mt-0.5">{{ item.rejection_note }}</p>
                    </div>

                    <!-- Current file -->
                    <div v-if="item.document" class="mt-3 flex items-center justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2.5">
                        <div class="flex min-w-0 items-center gap-2">
                            <svg class="h-5 w-5 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M4 4a2 2 0 0 1 2-2h4.586A2 2 0 0 1 12 2.586L15.414 6A2 2 0 0 1 16 7.414V16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4Z" clip-rule="evenodd" />
                            </svg>
                            <div class="min-w-0">
                                <p class="truncate text-sm text-gray-800" :class="{ 'line-through decoration-rose-400': item.status === 'rejected' }">
                                    {{ item.document.original_name }}
                                </p>
                                <p class="text-xs text-gray-500">{{ fileSize(item.document.size) }} · uploaded {{ timeAgo(item.document.uploaded_at) }}</p>
                            </div>
                        </div>
                        <div class="flex shrink-0 gap-3 text-sm font-medium">
                            <a v-if="item.document.preview_url" :href="item.document.preview_url" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:text-indigo-500">View</a>
                            <a :href="item.document.download_url" rel="noreferrer" class="text-indigo-600 hover:text-indigo-500">Download</a>
                        </div>
                    </div>

                    <!-- Upload -->
                    <div v-if="item.can_upload" class="mt-4">
                        <label
                            :for="`file-${item.id}`"
                            class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed px-4 py-4 text-sm font-medium transition sm:py-3"
                            :class="[
                                item.status === 'rejected' || !item.document
                                    ? 'border-indigo-300 bg-indigo-50/50 text-indigo-700 hover:border-indigo-400'
                                    : 'border-gray-200 text-gray-600 hover:border-gray-300',
                                activeUpload && activeUpload !== item.id ? 'pointer-events-none opacity-50' : '',
                            ]"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M9.25 13.25a.75.75 0 0 0 1.5 0V4.636l2.955 3.129a.75.75 0 0 0 1.09-1.03l-4.25-4.5a.75.75 0 0 0-1.09 0l-4.25 4.5a.75.75 0 1 0 1.09 1.03L9.25 4.636v8.614Z" />
                                <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                            </svg>
                            <span v-if="activeUpload === item.id">Uploading… {{ uploadState[item.id]?.progress ?? 0 }}%</span>
                            <span v-else>{{ actionLabel(item) }}<span class="hidden sm:inline"> or drop it here</span></span>
                        </label>
                        <input
                            :id="`file-${item.id}`"
                            type="file"
                            class="sr-only"
                            :accept="uploads.accept"
                            :disabled="Boolean(activeUpload)"
                            @change="onFileInput(item, $event)"
                        />

                        <div v-if="activeUpload === item.id" class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full bg-indigo-500 transition-all" :style="{ width: `${uploadState[item.id]?.progress ?? 0}%` }" />
                        </div>

                        <p v-if="uploadState[item.id]?.error" class="mt-2 text-sm text-rose-600" role="alert">
                            {{ uploadState[item.id].error }}
                        </p>
                    </div>

                    <p v-else-if="item.status === 'approved'" class="mt-3 text-sm text-emerald-700">Verified. Nothing more needed here.</p>
                </li>
            </ul>

            <p class="mt-8 text-center text-xs text-gray-400">
                Accepted formats: {{ uploads.extensions.join(', ').toUpperCase() }} · up to {{ maxMb }} MB per file.<br />
                This page is private to you. Please don't share the link.
            </p>

            <p v-if="contact" class="mt-4 text-center text-sm text-gray-500">
                Questions? Contact {{ contact.name }} at
                <a :href="`mailto:${contact.email}`" class="font-medium text-indigo-600 hover:text-indigo-500">{{ contact.email }}</a>
            </p>
        </main>
    </div>
</template>

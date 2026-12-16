<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useKanbanStore } from '@/Stores/useKanbanStore';
import { ITEM_STATUS, STAGE_ACCENT, fileSize, formatDate, timeAgo } from '@/Support/format';

const emit = defineEmits(['request-move']);

const store = useKanbanStore();

const open = computed(() => store.activeClientId !== null);
const client = computed(() => store.detail);
const stage = computed(() => (client.value ? store.stageMap[client.value.stage] : null));

const rejecting = ref(null);
const rejectNote = ref('');
const rejectInput = ref(null);

const newItem = ref({ title: '', description: '', is_required: true });
const showAddItem = ref(false);
const copied = ref(false);
const tab = ref('checklist');

watch(
    () => store.activeClientId,
    () => {
        rejecting.value = null;
        rejectNote.value = '';
        showAddItem.value = false;
        editing.value = false;
        tab.value = 'checklist';
    },
);

const sortedItems = computed(() => client.value?.items ?? []);

const transitions = computed(() =>
    (client.value?.transitions ?? []).map((t) => ({
        ...t,
        stage: store.stageMap[t.to],
        forward: store.stages.findIndex((s) => s.value === t.to) > store.stages.findIndex((s) => s.value === client.value.stage),
    })),
);

async function startReject(item) {
    rejecting.value = item.id;
    rejectNote.value = '';
    await nextTick();
    rejectInput.value?.[0]?.focus?.() ?? rejectInput.value?.focus?.();
}

async function submitReject(item) {
    if (rejectNote.value.trim().length < 3) return;
    const result = await store.rejectItem(item.id, rejectNote.value.trim());
    if (result.ok) rejecting.value = null;
}

async function submitNewItem() {
    if (!newItem.value.title.trim()) return;
    const result = await store.addItem({ ...newItem.value, title: newItem.value.title.trim() });
    if (result.ok) {
        newItem.value = { title: '', description: '', is_required: true };
        showAddItem.value = false;
    }
}

function removeItem(item) {
    const warning = item.document
        ? `Remove "${item.title}" and its uploaded file(s)? This cannot be undone.`
        : `Remove "${item.title}" from the checklist?`;
    if (window.confirm(warning)) store.removeItem(item.id);
}

async function copyPortalLink() {
    try {
        await navigator.clipboard.writeText(client.value.portal.url);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        window.prompt('Copy the portal link:', client.value.portal.url);
    }
}

function rotateLink() {
    if (window.confirm('Generate a new link? The current link will stop working immediately.')) {
        store.resendPortalLink(true);
    }
}

function deleteClient() {
    if (!window.confirm(`Delete ${client.value.name} and all uploaded documents? This cannot be undone.`)) return;

    router.delete(route('board.clients.destroy', client.value.id), {
        preserveScroll: true,
        onSuccess: () => store.closeClient(),
    });
}

// Editing client details
const editing = ref(false);
const editForm = ref({});

function startEdit() {
    const { name, company_name, email, phone, notes } = client.value;
    editForm.value = { name, company_name, email, phone, notes, resend_link: true };
    editing.value = true;
}

const emailChanged = computed(() => editing.value && editForm.value.email?.trim().toLowerCase() !== client.value?.email.toLowerCase());

async function saveEdit() {
    const result = await store.updateClient(editForm.value);
    if (result.ok) editing.value = false;
}

// Uploading on the client's behalf
const uploadingItem = ref(null);
const uploadProgress = ref(0);

async function onTeamUpload(item, event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;

    uploadingItem.value = item.id;
    uploadProgress.value = 0;
    await store.uploadItem(item.id, file, (p) => (uploadProgress.value = p));
    uploadingItem.value = null;
}

const ACTOR_DOT = { user: 'bg-indigo-500', client: 'bg-amber-500', system: 'bg-gray-400' };
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-40 bg-black/40 backdrop-blur-[2px]" @click="store.closeClient()" />
        </Transition>

        <Transition
            enter-active-class="transform transition duration-200 ease-out"
            enter-from-class="translate-x-full"
            leave-active-class="transform transition duration-150 ease-in"
            leave-to-class="translate-x-full"
        >
            <aside
                v-if="open"
                class="glass-strong fixed inset-y-0 right-0 z-50 flex w-full max-w-xl flex-col !rounded-none sm:!rounded-l-3xl"
                role="dialog"
                aria-modal="true"
                aria-labelledby="drawer-title"
                @keydown.esc="store.closeClient()"
            >
                <!-- Loading -->
                <div v-if="store.detailLoading || !client" class="flex flex-1 items-center justify-center text-sm text-gray-500">
                    Loading client…
                </div>

                <template v-else>
                    <!-- Header -->
                    <header class="border-b border-gray-200 px-6 py-5">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-gray-500">
                                    <span class="h-2 w-2 rounded-full" :class="STAGE_ACCENT[client.stage]" />
                                    {{ stage?.label }} · {{ timeAgo(client.stage_changed_at) }}
                                </div>
                                <h2 id="drawer-title" class="mt-1 truncate text-lg font-semibold text-gray-900">
                                    {{ client.name }}
                                </h2>
                                <p class="truncate text-sm text-gray-500">
                                    <span v-if="client.company_name">{{ client.company_name }} · </span>{{ client.email }}
                                    <span v-if="client.phone"> · {{ client.phone }}</span>
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                            <a
                                :href="client.portal.url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-indigo-600 hover:bg-indigo-50"
                                title="Open the client's portal in a new tab. Your visit is not recorded as the client's."
                            >
                                Preview portal <Icon name="arrow-up-right" class="h-3.5 w-3.5" />
                            </a>
                            <button
                                type="button"
                                class="rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                                aria-label="Close"
                                title="Close"
                                @click="store.closeClient()"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" /></svg>
                            </button>
                            </div>
                        </div>

                        <!-- Stage moves: keyboard / touch friendly alternative to drag-and-drop -->
                        <p v-if="store.readOnly" class="mt-4 rounded-md bg-rose-50 px-3 py-2 text-xs text-rose-800">
                            The board is read-only until the workspace is subscribed. You can still view and download everything.
                        </p>
                        <div v-else-if="transitions.length" class="mt-4 flex flex-wrap gap-2">
                            <button
                                v-for="t in transitions"
                                :key="t.to"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold shadow-sm ring-1 ring-inset disabled:cursor-not-allowed disabled:opacity-50"
                                :class="t.forward
                                    ? (t.blockers.length ? 'bg-surface text-gray-700 ring-gray-300 hover:bg-gray-50' : 'bg-indigo-600 text-white ring-indigo-600 hover:bg-indigo-500')
                                    : 'bg-surface text-gray-700 ring-gray-300 hover:bg-gray-50'"
                                :disabled="store.isPending(client.id)"
                                :title="t.blockers.length ? `Blocked by: ${t.blockers.map((b) => b.title).join(', ')}` : ''"
                                @click="emit('request-move', { id: client.id, to: t.to })"
                            >
                                <Icon v-if="!t.forward" name="arrow-left" class="h-3.5 w-3.5" />
                                {{ t.forward ? 'Move to' : 'Back to' }} {{ t.stage?.label }}
                                <Icon v-if="t.forward" name="arrow-right" class="h-3.5 w-3.5" />
                                <span v-if="t.blockers.length" class="rounded bg-amber-100 px-1 text-[10px] font-medium text-amber-800">
                                    {{ t.blockers.length }} blocking
                                </span>
                            </button>
                        </div>
                        <p v-else class="mt-4 text-xs text-gray-500">This onboarding is complete. The card is in its final stage.</p>
                    </header>

                    <!-- Tabs -->
                    <nav class="flex gap-6 border-b border-gray-200 px-6 text-sm">
                        <button
                            v-for="key in ['checklist', 'activity', 'details']"
                            :key="key"
                            type="button"
                            class="-mb-px border-b-2 py-3 font-medium capitalize"
                            :class="tab === key ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                            @click="tab = key"
                        >
                            {{ key }}
                            <span v-if="key === 'checklist'" class="ml-1 text-xs text-gray-400">
                                {{ client.checklist.required_ready }}/{{ client.checklist.required_total }}
                            </span>
                        </button>
                    </nav>

                    <div class="flex-1 overflow-y-auto px-6 py-5" :class="{ 'pointer-events-none opacity-60': store.detailBusy }">
                        <!-- Checklist -->
                        <section v-if="tab === 'checklist'" class="space-y-3">
                            <p v-if="!client.checklist_open" class="rounded-md bg-gray-50 px-3 py-2 text-xs text-gray-600">
                                The checklist is locked in this stage. Move the card back to Under Review to make changes.
                            </p>

                            <div
                                v-for="item in sortedItems"
                                :key="item.id"
                                class="rounded-lg border p-4"
                                :class="item.status === 'rejected' ? 'border-rose-200 bg-rose-50/40' : 'border-gray-200'"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-medium text-gray-900">{{ item.title }}</h3>
                                            <span v-if="item.is_required" class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Required</span>
                                            <span v-else class="text-[10px] font-semibold uppercase tracking-wide text-gray-300">Optional</span>
                                        </div>
                                        <p v-if="item.description" class="mt-0.5 text-xs text-gray-500">{{ item.description }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset" :class="ITEM_STATUS[item.status].classes">
                                        {{ ITEM_STATUS[item.status].label }}
                                    </span>
                                </div>

                                <!-- Current file -->
                                <div v-if="item.document" class="mt-3 flex items-center justify-between gap-3 rounded-md bg-gray-50 px-3 py-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-medium text-gray-800">{{ item.document.original_name }}</p>
                                        <p class="text-[11px] text-gray-500">
                                            {{ fileSize(item.document.size) }} · {{ timeAgo(item.document.uploaded_at) }}
                                            <span v-if="item.uploads_count > 1"> · version {{ item.uploads_count }}</span>
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 gap-2 text-xs font-medium">
                                        <a v-if="item.document.preview_url" :href="item.document.preview_url" target="_blank" rel="noopener" class="text-indigo-600 hover:text-indigo-500">Preview</a>
                                        <a :href="item.document.download_url" class="text-indigo-600 hover:text-indigo-500">Download</a>
                                    </div>
                                </div>

                                <p v-if="item.status === 'rejected' && item.rejection_note" class="mt-2 text-xs text-rose-700">
                                    <span class="font-semibold">Rejected:</span> {{ item.rejection_note }}
                                </p>
                                <p v-if="item.status === 'approved' && item.reviewer" class="mt-2 text-[11px] text-gray-500">
                                    Approved by {{ item.reviewer.name }} {{ timeAgo(item.reviewed_at) }}
                                </p>

                                <!-- Review actions -->
                                <div v-if="client.checklist_open && !store.readOnly" class="mt-3 flex flex-wrap items-center gap-2">
                                    <template v-if="item.status === 'uploaded'">
                                        <button type="button" class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-500" @click="store.approveItem(item.id)">
                                            Approve
                                        </button>
                                    </template>
                                    <button
                                        v-if="['uploaded', 'approved'].includes(item.status) && rejecting !== item.id"
                                        type="button"
                                        class="rounded-md bg-surface px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-200 hover:bg-rose-50"
                                        @click="startReject(item)"
                                    >
                                        Reject
                                    </button>
                                    <label
                                        v-if="item.status !== 'approved'"
                                        class="cursor-pointer rounded-md bg-surface px-2.5 py-1 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50"
                                        :class="{ 'pointer-events-none opacity-60': uploadingItem !== null }"
                                        :title="'Attach a file you received from the client another way (e-mail, WhatsApp, in person)'"
                                    >
                                        <template v-if="uploadingItem === item.id">Uploading {{ uploadProgress }}%</template>
                                        <template v-else>{{ item.document ? 'Replace file' : 'Upload for client' }}</template>
                                        <input type="file" class="sr-only" :disabled="uploadingItem !== null" @change="onTeamUpload(item, $event)" />
                                    </label>
                                    <button type="button" class="ml-auto text-xs text-gray-400 hover:text-rose-600" @click="removeItem(item)">
                                        Remove
                                    </button>
                                </div>

                                <form v-if="rejecting === item.id" class="mt-3 space-y-2" @submit.prevent="submitReject(item)">
                                    <label :for="`reject-${item.id}`" class="block text-xs font-medium text-gray-700">
                                        Tell the client what to fix (they will see this)
                                    </label>
                                    <textarea
                                        :id="`reject-${item.id}`"
                                        ref="rejectInput"
                                        v-model="rejectNote"
                                        rows="2"
                                        required
                                        minlength="3"
                                        maxlength="1000"
                                        class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-rose-500 focus:ring-rose-500"
                                        placeholder="e.g. The scan is cropped. Please upload all pages."
                                    />
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="rounded-md px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100" @click="rejecting = null">Cancel</button>
                                        <button type="submit" class="rounded-md bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-rose-500 disabled:opacity-50" :disabled="rejectNote.trim().length < 3">
                                            Reject &amp; notify client
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Add item -->
                            <template v-if="client.checklist_open && !store.readOnly">
                                <button
                                    v-if="!showAddItem"
                                    type="button"
                                    class="w-full rounded-lg border border-dashed border-gray-300 py-2.5 text-sm font-medium text-gray-600 hover:border-indigo-400 hover:text-indigo-600"
                                    @click="showAddItem = true"
                                >
                                    + Request another document
                                </button>
                                <form v-else class="space-y-3 rounded-lg border border-gray-200 p-4" @submit.prevent="submitNewItem">
                                    <input v-model="newItem.title" type="text" required maxlength="160" placeholder="Document title" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                    <textarea v-model="newItem.description" rows="2" maxlength="1000" placeholder="Instructions for the client (optional)" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                    <div class="flex items-center justify-between">
                                        <label class="flex items-center gap-2 text-sm text-gray-700">
                                            <input v-model="newItem.is_required" type="checkbox" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                            Required
                                        </label>
                                        <div class="flex gap-2">
                                            <button type="button" class="rounded-md px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-100" @click="showAddItem = false">Cancel</button>
                                            <button type="submit" class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">Add</button>
                                        </div>
                                    </div>
                                </form>
                            </template>
                        </section>

                        <!-- Activity -->
                        <section v-else-if="tab === 'activity'">
                            <ol class="relative space-y-4 border-l border-gray-200 pl-5">
                                <li v-for="entry in client.activity" :key="entry.id" class="relative">
                                    <span class="absolute -left-[25px] top-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-surface" :class="ACTOR_DOT[entry.actor_type]" />
                                    <p class="text-sm text-gray-800">{{ entry.description }}</p>
                                    <p class="text-[11px] text-gray-400" :title="formatDate(entry.created_at)">
                                        {{ timeAgo(entry.created_at) }} · {{ entry.actor_type }}
                                    </p>
                                </li>
                            </ol>
                            <p v-if="!client.activity.length" class="text-sm text-gray-500">No activity yet.</p>
                        </section>

                        <!-- Details -->
                        <section v-else class="space-y-6">
                            <div>
                                <div class="flex items-center justify-between">
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Client details</h3>
                                    <button v-if="!editing && !store.readOnly" type="button" class="text-xs font-medium text-indigo-600 hover:text-indigo-500" @click="startEdit">Edit</button>
                                </div>

                                <form v-if="editing" class="mt-3 space-y-3" @submit.prevent="saveEdit">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label class="block text-xs text-gray-600">Contact name
                                            <input v-model="editForm.name" required maxlength="120" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                        </label>
                                        <label class="block text-xs text-gray-600">Company
                                            <input v-model="editForm.company_name" maxlength="160" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                        </label>
                                        <label class="block text-xs text-gray-600">E-mail
                                            <input v-model="editForm.email" type="email" required maxlength="190" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                        </label>
                                        <label class="block text-xs text-gray-600">Phone
                                            <input v-model="editForm.phone" type="tel" maxlength="50" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                        </label>
                                    </div>
                                    <label class="block text-xs text-gray-600">Internal notes
                                        <textarea v-model="editForm.notes" rows="3" maxlength="5000" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                    </label>
                                    <label v-if="emailChanged && client.checklist_open" class="flex items-center gap-2 text-xs text-gray-700">
                                        <input v-model="editForm.resend_link" type="checkbox" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                        Send the portal link to the new address
                                    </label>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="rounded-md px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-100" @click="editing = false">Cancel</button>
                                        <button type="submit" class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">Save</button>
                                    </div>
                                </form>

                                <dl v-else class="mt-3 grid grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <dt class="text-xs text-gray-500">Contact</dt>
                                        <dd class="text-gray-800">{{ client.name }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Company</dt>
                                        <dd class="text-gray-800">{{ client.company_name || '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">E-mail</dt>
                                        <dd class="truncate text-gray-800"><a :href="`mailto:${client.email}`" class="hover:text-indigo-600">{{ client.email }}</a></dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Phone</dt>
                                        <dd class="text-gray-800">{{ client.phone || '—' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Client portal link</h3>
                                <div class="mt-2 flex gap-2">
                                    <input :value="client.portal.url" readonly class="block w-full truncate rounded-md border-gray-300 bg-gray-50 text-xs text-gray-600" @focus="$event.target.select()" />
                                    <button type="button" class="shrink-0 rounded-md bg-surface px-3 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50" @click="copyPortalLink">
                                        {{ copied ? 'Copied' : 'Copy' }}
                                    </button>
                                </div>
                                <p class="mt-1 text-[11px]" :class="client.portal.expired ? 'text-rose-600' : 'text-gray-500'">
                                    {{ client.portal.expired ? 'Expired' : 'Valid until' }} {{ formatDate(client.portal.expires_at) }}
                                </p>
                                <div v-if="client.checklist_open && !store.readOnly" class="mt-3 flex gap-2">
                                    <button type="button" class="rounded-md bg-surface px-3 py-1.5 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50" @click="store.resendPortalLink(false)">
                                        Re-send link
                                    </button>
                                    <button type="button" class="rounded-md px-3 py-1.5 text-xs font-medium text-gray-500 hover:text-rose-600" @click="rotateLink">
                                        Generate new link
                                    </button>
                                </div>
                            </div>

                            <div v-if="client.notes && !editing">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Notes</h3>
                                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ client.notes }}</p>
                            </div>

                            <dl class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <dt class="text-xs text-gray-500">Added</dt>
                                    <dd class="text-gray-800">{{ formatDate(client.created_at) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500">Portal last opened</dt>
                                    <dd class="text-gray-800">{{ client.portal_last_viewed_at ? timeAgo(client.portal_last_viewed_at) : 'Never' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500">Last reminder</dt>
                                    <dd class="text-gray-800">{{ client.last_reminder_sent_at ? timeAgo(client.last_reminder_sent_at) : 'None' }}</dd>
                                </div>
                            </dl>

                            <div v-if="client.can.delete && !store.readOnly" class="border-t border-gray-200 pt-4">
                                <button type="button" class="text-xs font-medium text-rose-600 hover:text-rose-500" @click="deleteClient">
                                    Delete client and documents
                                </button>
                            </div>
                        </section>
                    </div>
                </template>
            </aside>
        </Transition>
    </Teleport>
</template>

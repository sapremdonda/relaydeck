<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { formatDate, timeAgo } from '@/Support/format';

const props = defineProps({
    workspace: { type: Object, required: true },
    members: { type: Array, required: true },
    invitations: { type: Array, required: true },
    can: { type: Object, required: true },
});

const page = usePage();
const flash = computed(() => page.props.flash ?? {});
const errors = computed(() => page.props.errors ?? {});

const inviteForm = useForm({ email: '' });
const renameForm = useForm({ name: props.workspace.name });
const copied = ref(false);

function invite() {
    inviteForm.post(route('team.invitations.store'), {
        preserveScroll: true,
        onSuccess: () => inviteForm.reset(),
    });
}

function rename() {
    renameForm.patch(route('team.workspace.update'), { preserveScroll: true });
}

async function copyInvite() {
    try {
        await navigator.clipboard.writeText(flash.value.invite_url);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        window.prompt('Copy the invitation link:', flash.value.invite_url);
    }
}

function removeMember(member) {
    if (window.confirm(`Remove ${member.name}? They will immediately lose access to every client on this board.`)) {
        router.delete(route('team.members.destroy', member.id), { preserveScroll: true });
    }
}

function revoke(invitation) {
    router.delete(route('team.invitations.destroy', invitation.id), { preserveScroll: true });
}

function resend(invitation) {
    router.post(route('team.invitations.resend', invitation.id), {}, { preserveScroll: true });
}

// Ownership transfer needs the owner's password.
const transferTarget = ref(null);
const transferForm = useForm({ password: '' });

function confirmTransfer() {
    transferForm.post(route('team.members.owner', transferTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            transferTarget.value = null;
            transferForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Team" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-900">Team</h1>
            <p class="text-sm text-gray-500">People who can see and manage clients in {{ workspace.name }}.</p>
        </template>

        <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="flash.success" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20" role="status">
                {{ flash.success }}
            </div>
            <div v-if="errors.member" class="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-inset ring-rose-600/20" role="alert">
                {{ errors.member }}
            </div>

            <!-- Invite -->
            <section v-if="can.manage" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h2 class="text-base font-semibold text-gray-900">Invite a teammate</h2>
                <p class="mt-1 text-sm text-gray-500">
                    They'll get an e-mail with a link to set their name and password. Teammates can add clients, review documents and move cards.
                    Only you, the owner, can override the checklist, delete clients and manage the team.
                </p>
                <form class="mt-4 flex flex-col gap-3 sm:flex-row" @submit.prevent="invite">
                    <div class="flex-1">
                        <TextInput v-model="inviteForm.email" type="email" class="block w-full" placeholder="colleague@agency.com" required />
                        <InputError :message="inviteForm.errors.email" class="mt-1" />
                    </div>
                    <PrimaryButton :disabled="inviteForm.processing" class="justify-center">Send invite</PrimaryButton>
                </form>

                <div v-if="flash.invite_url" class="mt-4 rounded-lg bg-indigo-50 p-3">
                    <p class="text-xs text-indigo-900">Prefer to send it yourself (e.g. on Slack)? This link works for 7 days:</p>
                    <div class="mt-2 flex gap-2">
                        <input :value="flash.invite_url" readonly class="block w-full truncate rounded-md border-indigo-200 bg-white text-xs text-gray-700" @focus="$event.target.select()" />
                        <button type="button" class="shrink-0 rounded-md bg-white px-3 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200 hover:bg-indigo-100" @click="copyInvite">
                            {{ copied ? 'Copied' : 'Copy' }}
                        </button>
                    </div>
                </div>
            </section>

            <!-- Members -->
            <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <h2 class="border-b border-gray-100 px-6 py-4 text-base font-semibold text-gray-900">
                    Members <span class="ml-1 text-sm font-normal text-gray-400">{{ members.length }}</span>
                </h2>
                <ul class="divide-y divide-gray-100">
                    <li v-for="member in members" :key="member.id" class="flex flex-wrap items-center gap-3 px-6 py-4">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">
                            {{ member.name.charAt(0).toUpperCase() }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-gray-900">
                                {{ member.name }} <span v-if="member.is_you" class="text-gray-400">(you)</span>
                            </p>
                            <p class="truncate text-xs text-gray-500">{{ member.email }}</p>
                        </div>
                        <span
                            class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                            :class="member.role === 'owner' ? 'bg-amber-50 text-amber-800 ring-amber-600/20' : 'bg-gray-50 text-gray-600 ring-gray-500/20'"
                        >
                            {{ member.role === 'owner' ? 'Owner' : 'Member' }}
                        </span>
                        <div v-if="can.manage && member.role !== 'owner'" class="flex gap-3 text-xs font-medium">
                            <button type="button" class="text-gray-500 hover:text-indigo-600" @click="transferTarget = member">Make owner</button>
                            <button type="button" class="text-gray-500 hover:text-rose-600" @click="removeMember(member)">Remove</button>
                        </div>
                    </li>
                </ul>
            </section>

            <!-- Pending invitations -->
            <section v-if="invitations.length" class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <h2 class="border-b border-gray-100 px-6 py-4 text-base font-semibold text-gray-900">Pending invitations</h2>
                <ul class="divide-y divide-gray-100">
                    <li v-for="invitation in invitations" :key="invitation.id" class="flex flex-wrap items-center gap-3 px-6 py-4">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm text-gray-900">{{ invitation.email }}</p>
                            <p class="text-xs" :class="invitation.expired ? 'text-rose-600' : 'text-gray-500'">
                                <template v-if="invitation.expired">Expired {{ timeAgo(invitation.expires_at) }}</template>
                                <template v-else>Expires {{ timeAgo(invitation.expires_at) }}</template>
                                <template v-if="invitation.invited_by"> · invited by {{ invitation.invited_by }}</template>
                            </p>
                        </div>
                        <div v-if="can.manage" class="flex gap-3 text-xs font-medium">
                            <button type="button" class="text-gray-500 hover:text-indigo-600" @click="resend(invitation)">Re-send</button>
                            <button type="button" class="text-gray-500 hover:text-rose-600" @click="revoke(invitation)">Cancel</button>
                        </div>
                    </li>
                </ul>
            </section>

            <!-- Workspace settings -->
            <section v-if="can.manage" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h2 class="text-base font-semibold text-gray-900">Workspace name</h2>
                <p class="mt-1 text-sm text-gray-500">Clients see this name on their portal and in every e-mail.</p>
                <form class="mt-4 flex flex-col gap-3 sm:flex-row" @submit.prevent="rename">
                    <div class="flex-1">
                        <TextInput v-model="renameForm.name" class="block w-full" required maxlength="120" />
                        <InputError :message="renameForm.errors.name" class="mt-1" />
                    </div>
                    <SecondaryButton type="submit" :disabled="renameForm.processing || renameForm.name === workspace.name">Save</SecondaryButton>
                </form>
            </section>
        </div>

        <!-- Transfer ownership -->
        <Modal :show="transferTarget !== null" max-width="md" @close="transferTarget = null">
            <form v-if="transferTarget" class="p-6" @submit.prevent="confirmTransfer">
                <h2 class="text-lg font-semibold text-gray-900">Make {{ transferTarget.name }} the owner?</h2>
                <p class="mt-2 text-sm text-gray-600">
                    They will be able to manage the team, override checklist checks and delete clients. You will become a regular member.
                </p>
                <label for="transfer-password" class="mt-4 block text-sm font-medium text-gray-700">Confirm with your password</label>
                <TextInput id="transfer-password" v-model="transferForm.password" type="password" class="mt-1 block w-full" required autocomplete="current-password" />
                <InputError :message="transferForm.errors.password" class="mt-1" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton type="button" @click="transferTarget = null">Cancel</SecondaryButton>
                    <PrimaryButton :disabled="transferForm.processing">Transfer ownership</PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>

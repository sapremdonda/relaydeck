<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    defaultChecklist: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const blankChecklist = () => props.defaultChecklist.map((item) => ({ ...item }));

const form = useForm({
    name: '',
    company_name: '',
    email: '',
    phone: '',
    notes: '',
    checklist: blankChecklist(),
});

watch(
    () => props.show,
    (visible) => {
        if (visible) {
            form.reset();
            form.clearErrors();
            form.checklist = blankChecklist();
        }
    },
);

function addRow() {
    form.checklist.push({ title: '', description: '', is_required: true });
}

function removeRow(index) {
    form.checklist.splice(index, 1);
}

function submit() {
    form.post(route('board.clients.store'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <Modal :show="show" max-width="2xl" @close="emit('close')">
        <form class="flex max-h-[90vh] flex-col" @submit.prevent="submit">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-gray-900">Add a client</h2>
                <p class="mt-1 text-sm text-gray-500">
                    The card starts in <strong>Invited</strong> and the client is e-mailed a private upload link right away.
                </p>
            </div>

            <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="client-name" value="Contact name" />
                        <TextInput id="client-name" v-model="form.name" class="mt-1 block w-full" required autofocus />
                        <InputError :message="form.errors.name" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="client-company" value="Company (optional)" />
                        <TextInput id="client-company" v-model="form.company_name" class="mt-1 block w-full" />
                        <InputError :message="form.errors.company_name" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="client-email" value="E-mail" />
                        <TextInput id="client-email" v-model="form.email" type="email" class="mt-1 block w-full" required />
                        <InputError :message="form.errors.email" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="client-phone" value="Phone (optional)" />
                        <TextInput id="client-phone" v-model="form.phone" type="tel" class="mt-1 block w-full" />
                        <InputError :message="form.errors.phone" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <InputLabel for="client-notes" value="Internal notes (optional)" />
                        <textarea
                            id="client-notes"
                            v-model="form.notes"
                            rows="2"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-gray-900">Requested documents</h3>
                        <button type="button" class="text-sm font-medium text-indigo-600 hover:text-indigo-500" @click="addRow">+ Add item</button>
                    </div>
                    <InputError :message="form.errors.checklist" class="mt-1" />

                    <ul class="mt-3 space-y-3">
                        <li v-for="(item, index) in form.checklist" :key="index" class="rounded-lg border border-gray-200 p-3">
                            <div class="flex gap-3">
                                <div class="flex-1 space-y-2">
                                    <TextInput v-model="item.title" class="block w-full text-sm" placeholder="Document title" required />
                                    <InputError :message="form.errors[`checklist.${index}.title`]" />
                                    <TextInput v-model="item.description" class="block w-full text-sm" placeholder="Instructions (optional)" />
                                </div>
                                <div class="flex flex-col items-end justify-between">
                                    <button
                                        type="button"
                                        class="text-xs text-gray-400 hover:text-rose-600 disabled:invisible"
                                        :disabled="form.checklist.length === 1"
                                        @click="removeRow(index)"
                                    >
                                        Remove
                                    </button>
                                    <label class="flex items-center gap-1.5 text-xs text-gray-700">
                                        <input v-model="item.is_required" type="checkbox" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                        Required
                                    </label>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                <SecondaryButton type="button" @click="emit('close')">Cancel</SecondaryButton>
                <PrimaryButton :disabled="form.processing" :class="{ 'opacity-50': form.processing }">
                    Add client &amp; send invite
                </PrimaryButton>
            </div>
        </form>
    </Modal>
</template>

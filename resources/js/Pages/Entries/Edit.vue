<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    raffle: {
        type: Object,
        required: true,
    },
    entry: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: props.entry.name,
    reference: props.entry.reference ?? '',
    description: props.entry.description ?? '',
});

const submit = () =>
    form.put(route('raffles.entries.update', [props.raffle.id, props.entry.id]));
</script>

<template>
    <Head :title="`Edit ${entry.name}`" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Edit entry
            </h2>
        </template>

        <div class="p-4 sm:p-6 lg:p-8">
            <form
                class="max-w-2xl space-y-6 rounded-lg bg-white p-6 shadow-sm"
                @submit.prevent="submit"
            >
                <div>
                    <InputLabel for="name" value="Name" />
                    <TextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block w-full"
                        required
                        autofocus
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="reference" value="Reference (optional)" />
                    <TextInput
                        id="reference"
                        v-model="form.reference"
                        type="text"
                        class="mt-1 block w-full"
                    />
                    <p class="mt-1 text-sm text-gray-500">
                        A ticket number, employee ID or similar. It must be
                        unique within the raffle.
                    </p>
                    <InputError class="mt-2" :message="form.errors.reference" />
                </div>

                <div>
                    <InputLabel for="description" value="Description (optional)" />
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-marian-500 focus:ring-marian-500"
                    />
                    <InputError class="mt-2" :message="form.errors.description" />
                </div>

                <div class="flex items-center gap-4">
                    <PrimaryButton :disabled="form.processing">
                        Save changes
                    </PrimaryButton>
                    <Link
                        :href="route('raffles.entries.index', raffle.id)"
                        class="text-sm text-gray-600 hover:text-gray-900"
                    >
                        Cancel
                    </Link>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrizeForm from '@/Pages/Prizes/Partials/PrizeForm.vue';
import { pluralize } from '@/utils/format';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    raffle: {
        type: Object,
        required: true,
    },
    prize: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    _method: 'put',
    name: props.prize.name,
    quantity: String(props.prize.quantity),
    value: props.prize.value ?? '',
    donor: props.prize.donor ?? '',
    photo: null,
    remove_photo: false,
});

// Sent as POST with _method=put, because files can only be uploaded with POST.
const submit = () =>
    form.post(route('raffles.prizes.update', [props.raffle.id, props.prize.id]), {
        forceFormData: true,
    });
</script>

<template>
    <Head :title="`Edit ${prize.name}`" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Edit prize
            </h2>
        </template>

        <div class="p-4 sm:p-6 lg:p-8">
            <div class="max-w-2xl rounded-lg bg-white p-6 shadow-sm">
                <p
                    v-if="prize.won_draws_count > 0"
                    class="mb-6 rounded-md bg-marian-50 px-4 py-3 text-sm text-marian-900"
                >
                    This prize already has
                    {{ pluralize(prize.won_draws_count, 'winner') }}.
                </p>

                <PrizeForm
                    :form="form"
                    :current-photo-url="prize.photo_url"
                    submit-label="Save changes"
                    @submit="submit"
                >
                    <template #actions>
                        <Link
                            :href="route('raffles.prizes.index', raffle.id)"
                            class="text-sm text-gray-600 hover:text-gray-900"
                        >
                            Cancel
                        </Link>
                    </template>
                </PrizeForm>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

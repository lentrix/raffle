<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { computed, onUnmounted, ref } from 'vue';

// An optional image field of an Inertia form, with a preview. Sets
// form[field] to the chosen file and form[removeField] (when given) to
// remove the current image.
const props = defineProps({
    form: { type: Object, required: true },
    field: { type: String, required: true },
    removeField: { type: String, default: null },
    label: { type: String, required: true },
    currentUrl: { type: String, default: null },
});

const fileInput = ref(null);
const newUrl = ref(null);

const revokeNewUrl = () => {
    if (newUrl.value) {
        URL.revokeObjectURL(newUrl.value);
        newUrl.value = null;
    }
};

const choose = (event) => {
    const file = event.target.files[0] ?? null;

    props.form[props.field] = file;

    if (props.removeField) {
        props.form[props.removeField] = false;
    }

    revokeNewUrl();
    newUrl.value = file ? URL.createObjectURL(file) : null;
};

const clearNew = () => {
    props.form[props.field] = null;
    fileInput.value.value = '';
    revokeNewUrl();
};

const shownUrl = computed(() => {
    if (newUrl.value) {
        return newUrl.value;
    }

    return props.removeField && props.form[props.removeField] ? null : props.currentUrl;
});

onUnmounted(revokeNewUrl);
</script>

<template>
    <div>
        <InputLabel :for="field" :value="label" />
        <div class="mt-2 flex flex-wrap items-start gap-4">
            <div
                class="flex h-32 w-32 shrink-0 items-center justify-center overflow-hidden rounded-md border border-gray-200 bg-gray-50"
            >
                <img
                    v-if="shownUrl"
                    :src="shownUrl"
                    alt="Preview"
                    class="h-full w-full object-contain"
                />
                <span v-else class="text-xs text-gray-400">No image</span>
            </div>

            <div class="space-y-2 text-sm">
                <input
                    :id="field"
                    ref="fileInput"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="block text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-marian-50 file:px-3 file:py-2 file:font-medium file:text-marian-800 hover:file:bg-marian-100"
                    @change="choose"
                />
                <p class="text-gray-500">JPG, PNG or WebP, up to 5 MB.</p>
                <button
                    v-if="form[field]"
                    type="button"
                    class="text-gray-600 underline hover:text-gray-900"
                    @click="clearNew"
                >
                    Don't use this image
                </button>
                <label
                    v-else-if="currentUrl && removeField"
                    class="flex items-center gap-2 text-gray-700"
                >
                    <Checkbox v-model:checked="form[removeField]" />
                    Remove the current image
                </label>
                <div
                    v-if="form.progress"
                    class="h-2 w-48 overflow-hidden rounded bg-gray-200"
                >
                    <div
                        class="h-full bg-marian-600"
                        :style="{ width: `${form.progress.percentage}%` }"
                    />
                </div>
            </div>
        </div>
        <InputError class="mt-2" :message="form.errors[field]" />
    </div>
</template>

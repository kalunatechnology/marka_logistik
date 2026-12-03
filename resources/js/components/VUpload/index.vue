<script setup>
import { ref, watch } from "vue";
import { any, bool, oneOf, string } from "vue-types";

const props = defineProps({
    label: string(),
    modelValue: any(),
    disabled: bool().def(false),
    errorMessage: string(),
    successMessage: string(),
    required: bool().def(false),
    previewImage: any(),
    accept: string().def(".jpg, .jpeg, .png"),
    roundedPreview: oneOf(["sm", "md", "xl", "full"]).def("md"),
});

const previewImage = ref(props.previewImage);

const emit = defineEmits(["update:modelValue"]);

const fileSelected = (evt) => {
    previewImage.value = URL.createObjectURL(evt.target.files[0]);
    emit("update:modelValue", evt.target.files[0]);
};

watch(
    () => props.previewImage,
    (value) => {
        previewImage.value = value;
    }
);
</script>

<template>
    <div class="">
        <label class="block text-sm font-medium text-slate-600 mb-1">
            {{ label }} <span class="text-rose-500" v-if="required">*</span>
        </label>
        <img
            class="w-28 h-28 mb-1"
            :src="previewImage"
            v-if="previewImage"
            :class="[`rounded-${roundedPreview}`]"
        />
        <input
            class="block w-full cursor-pointer bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-md"
            type="file"
            :accept="accept"
            @change="fileSelected"
        />
        <div
            class="text-xs mt-1"
            :class="[
                {
                    'text-rose-500': errorMessage,
                    'text-emerald-500': successMessage,
                },
            ]"
            v-if="errorMessage || successMessage"
        >
            {{ errorMessage || successMessage }}
        </div>
    </div>
</template>

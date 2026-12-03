<script setup>
import { string, bool, array, object } from 'vue-types'

const props = defineProps({
    label: string(),
    modelValue: object(),
    disabled: bool().def(false),
    errorMessage: string(),
    required: bool().def(false),
    name: string(),
    options: array().isRequired,
    labelWeight: string().def('font-medium'),
})

const emit = defineEmits(['update:modelValue'])
const updateValue = (event) => {
    emit('update:modelValue', JSON.parse(event.target.value))
}
</script>

<template>
    <div>
        <label class="block mb-1 text-sm text-slate-600" :class="labelWeight" :for="name" v-if="label">{{ label }} <span
                class="text-rose-500" v-if="required">*</span></label>
        <!-- Start -->
        <label class="flex items-center mb-2" v-for="(option, index) in options"
            :key="JSON.stringify(option.value) + index" :for="JSON.stringify(option.value) + index">
            <input type="radio" :name="name" class="cursor-pointer form-radio" @change="updateValue"
                :value="JSON.stringify(option.value)" :id="JSON.stringify(option.value) + index" :disabled="disabled"
                :checked="JSON.stringify(option.value) === JSON.stringify(modelValue)" />
            <span class="ml-2 text-sm">{{ option.label }}</span>
        </label>
        <!-- End -->
        <div class="mt-1 text-xs" :class="[{
            'text-rose-500': errorMessage
        }]" v-if="errorMessage">
            {{ errorMessage }}
        </div>
    </div>
</template>

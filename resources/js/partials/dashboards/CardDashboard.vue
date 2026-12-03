<script setup>
const props = defineProps({
    title: {
        type: String,
        required: true
    },
    value: {
        type: [String, Number, Object, Array], // Adjust types based on what you expect `value` to be
        required: true
    }
});
</script>

<template>
    <div
        class="flex flex-col h-full bg-white border rounded-sm shadow-lg col-span-full sm:col-span-6 xl:col-span-4 border-slate-200">
        <header class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-lg font-semibold text-slate-800">{{ title }}</h2>
        </header>
        <div class="px-5 pt-5 ">
            <div class="flex self-center justify-center my-4 text-center">
                <div class="mt-5 font-bold text-8xl text-slate-800">
                    {{ value }}
                </div>
            </div>
        </div>
    </div>
</template>

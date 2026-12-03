<script setup>
import { any, string, number, bool, oneOfType } from "vue-types";
import VArrowRight from "@/components/src/icons/solid/VArrowRight.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    title: string().isRequired,
    value: any().isRequired,
    visit: oneOfType([string(), number(), null]),
    semi: oneOfType([string(), number(), null]),
    tansya: oneOfType([string(), number(), null]),
    triple: oneOfType([string(), number(), null]),
    single: oneOfType([string(), number(), null]),
    customValue: oneOfType([string(), number(), bool(), null]),
});

const goToRoute = () => {
    if (props.visit) {
        router.visit(route(props.visit));
    }
};
</script>

<template>
    <div
        class="flex flex-col bg-white border rounded-sm shadow-lg col-span-full sm:col-span-6 xl:col-span-4 border-slate-200"
    >
        <header class="px-5 py-2 border-b border-slate-100">
            <h2 class="text-sm font-semibold text-slate-800">{{ title }}</h2>
        </header>
        <div class="flex items-center justify-between px-5">
            <div class="my-4 sm:text-center md:text-left">
                <div class="mr-2 text-2xl font-bold text-slate-800">
                    {{ value }}
                </div>
            </div>
            <VArrowRight
                class="cursor-pointer"
                v-if="props.route"
                @click="goToRoute"
            />
            <!-- Conditional rendering -->
        </div>
        <div
            class="flex justify-between py-2 px-5 text-sm bg-slate-100 font-medium"
            v-if="props.customValue"
        >
            <!-- <p>Tansya : {{ tansya }}</p> -->
            <p>Semi Trailer : {{ semi }}</p>
            <p>Triple Carrier : {{ triple }}</p>
            <p>Single Carrier : {{ single }}</p>
        </div>
    </div>
</template>

<script setup>
import { computed } from "vue";
import { string, oneOf, bool } from "vue-types";
import VEdit from "@/components/src/icons/VEdit.vue";

const icons = {
    VEdit,
};

const props = defineProps({
    label: string().def("Button"),
    size: oneOf(["extrasmall", "small", "medium", "large"]).def("medium"),
    isLoading: bool().def(false),
    disabled: bool().def(false),
    type: oneOf([
        "primary",
        "secondary",
        "danger",
        "success",
        "warning",
        "default",
        "outline-primary",
    ]).def("primary"),
    color: string().def(""),
    nativeType: oneOf(["button", "submit", "reset"]).def("button"),
    icon: string().def(""),
});

const emit = defineEmits(["click"]);

const resolvedVariant = computed(() => props.color || props.type || "primary");

const sizeClass = computed(() => {
    switch (props.size) {
        case "large":
            return "px-4 py-2.5 text-sm";
        case "small":
            return "px-3 py-1.5 text-xs";
        case "extrasmall":
            return "px-2.5 py-1 text-[11px]";
        default:
            return "px-3.5 py-2 text-xs sm:text-sm";
    }
});

const variantClass = computed(() => {
    switch (resolvedVariant.value) {
        case "danger":
            return "bg-rose-600 hover:bg-rose-700 border-rose-600 text-white focus:ring-rose-500/30";
        case "success":
            return "bg-emerald-600 hover:bg-emerald-700 border-emerald-600 text-white focus:ring-emerald-500/30";
        case "warning":
            return "bg-amber-500 hover:bg-amber-600 border-amber-500 text-white focus:ring-amber-400/30";
        case "secondary":
        case "default":
            return "bg-white hover:bg-slate-50 border-slate-200 text-slate-700 hover:text-slate-900 focus:ring-slate-300/40";
        case "outline-primary":
            return "bg-white hover:bg-sky-50 border-[#0876CD]/40 text-[#0876CD] focus:ring-[#0876CD]/20";
        default:
            return "bg-[#0876CD] hover:bg-[#163D64] border-[#0876CD] hover:border-[#163D64] text-white focus:ring-[#0876CD]/30";
    }
});
</script>

<template>
    <button
        :type="nativeType"
        :disabled="isLoading || disabled"
        @click.prevent="emit('click', $event)"
        class="inline-flex items-center justify-center gap-1.5 font-medium rounded-lg border shadow-xs transition-colors focus:outline-none focus:ring-2 focus:ring-offset-1 cursor-pointer whitespace-nowrap disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed disabled:shadow-none"
        :class="[sizeClass, variantClass]"
    >
        <svg
            v-if="isLoading"
            class="w-3.5 h-3.5 fill-current animate-spin shrink-0"
            viewBox="0 0 16 16"
        >
            <path
                d="M8 16a7.928 7.928 0 01-3.428-.77l.857-1.807A6.006 6.006 0 0014 8c0-3.309-2.691-6-6-6a6.006 6.006 0 00-5.422 8.572l-1.806.859A7.929 7.929 0 010 8c0-4.411 3.589-8 8-8s8 3.589 8 8-3.589 8-8 8z"
            />
        </svg>
        <component :is="icons[icon]" v-else-if="icon && icons[icon]" class="w-4 h-4 shrink-0" />
        <span>{{ isLoading ? "Loading..." : label }}</span>
    </button>
</template>

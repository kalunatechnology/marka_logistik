<script setup>
import { ref } from "vue";
import VButton from "@/components/VButton/Index.vue";
import { string, bool } from "vue-types";

const props = defineProps({
    align: string(),
    filterExists: bool().def(false),
});

const dropdownOpen = ref(false);

const emit = defineEmits(["clear", "apply"]);
</script>

<template>
    <div class="relative inline-flex">
        <button
            ref="trigger"
            type="button"
            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-medium rounded-lg border transition-colors bg-white border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#0876CD]/20"
            :class="filterExists ? 'border-[#0876CD]/40 text-[#0876CD] bg-sky-50/40' : ''"
            aria-haspopup="true"
            @click.prevent="dropdownOpen = !dropdownOpen"
            :aria-expanded="dropdownOpen"
        >
            <svg
                class="w-3.5 h-3.5 fill-current shrink-0"
                :class="filterExists ? 'text-[#0876CD]' : 'text-slate-500'"
                viewBox="0 0 16 16"
            >
                <path
                    d="M9 15H7a1 1 0 010-2h2a1 1 0 010 2zM11 11H5a1 1 0 010-2h6a1 1 0 010 2zM13 7H3a1 1 0 010-2h10a1 1 0 010 2zM15 3H1a1 1 0 010-2h14a1 1 0 010 2z"
                />
            </svg>
            <span>Filter</span>
        </button>
        <transition
            enter-active-class="transition duration-150 ease-out transform"
            enter-from-class="-translate-y-1 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-show="dropdownOpen"
                class="origin-top-right z-30 absolute top-full min-w-56 bg-white border border-slate-200 pt-1.5 rounded-xl shadow-lg overflow-visible mt-2 w-max"
                :class="align === 'right' ? 'right-0' : 'left-0'"
            >
                <div ref="dropdown">
                    <slot />

                    <div class="px-3 py-2.5 border-t border-slate-200 bg-slate-50 rounded-b-xl">
                        <div class="flex items-center justify-end gap-2">
                            <VButton label="Reset" type="default" @click="$emit('clear')" size="small" />
                            <VButton
                                label="Terapkan"
                                type="primary"
                                @click="dropdownOpen = false; $emit('apply');"
                                size="small"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

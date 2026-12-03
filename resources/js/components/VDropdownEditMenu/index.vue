<script setup>
import { ref, onMounted, onUnmounted } from "vue";
import { bool, string } from "vue-types";

const props = defineProps({
    align: string(),
    last: bool().def(false),
});
const dropdownOpen = ref(false);
const trigger = ref(null);
const dropdown = ref(null);

const clickHandler = ({ target }) => {
    if (!dropdownOpen.value) return;
    if (dropdown.value?.contains(target) || trigger.value?.contains(target)) return;
    dropdownOpen.value = false;
};

const keyHandler = ({ keyCode }) => {
    if (!dropdownOpen.value || keyCode !== 27) return;
    dropdownOpen.value = false;
};

onMounted(() => {
    document.addEventListener("click", clickHandler);
    document.addEventListener("keydown", keyHandler);
});

onUnmounted(() => {
    document.removeEventListener("click", clickHandler);
    document.removeEventListener("keydown", keyHandler);
});
</script>

<template>
    <div class="relative inline-flex">
        <button
            ref="trigger"
            type="button"
            class="p-1 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors"
            :class="{ 'bg-slate-100 text-slate-700': dropdownOpen }"
            aria-haspopup="true"
            @click.prevent.stop="dropdownOpen = !dropdownOpen"
            :aria-expanded="dropdownOpen"
        >
            <span class="sr-only">Menu</span>
            <svg class="w-6 h-6 fill-current" viewBox="0 0 32 32">
                <circle cx="16" cy="16" r="2" />
                <circle cx="10" cy="16" r="2" />
                <circle cx="22" cy="16" r="2" />
            </svg>
        </button>
        <transition
            enter-active-class="transition ease-out duration-150 transform"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-show="dropdownOpen"
                class="origin-top-right z-30 absolute bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden mt-1 min-w-[140px]"
                :class="
                    last
                        ? 'right-8 bottom-0'
                        : align === 'right'
                        ? 'right-0 top-full'
                        : 'left-0 top-full'
                "
            >
                <ul
                    ref="dropdown"
                    @focusin="dropdownOpen = true"
                    @focusout="dropdownOpen = false"
                    @click="dropdownOpen = false"
                    class="divide-y divide-slate-100 text-xs"
                >
                    <slot />
                </ul>
            </div>
        </transition>
    </div>
</template>

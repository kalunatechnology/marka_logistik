<script setup>
import { computed } from "vue";

const props = defineProps({
    value: { type: String, default: "" },
    options: { type: Object, default: () => ({ width: 120 }) },
});

const size = computed(() => props.options?.width || 120);

// Deterministic 11x11 visual matrix seeded from value string
const cells = computed(() => {
    const str = String(props.value || "MARKA");
    let hash = 2166136261;
    for (let i = 0; i < str.length; i++) {
        hash ^= str.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
    }
    const grid = [];
    for (let r = 0; r < 11; r++) {
        for (let c = 0; c < 11; c++) {
            const inCorner =
                (r < 3 && c < 3) ||
                (r < 3 && c > 7) ||
                (r > 7 && c < 3);
            if (inCorner) {
                grid.push({ r, c, on: true });
            } else {
                const bit = ((hash >>> ((r * 11 + c) % 31)) ^ (r * 7 + c * 13)) & 1;
                grid.push({ r, c, on: bit === 1 });
            }
        }
    }
    return grid;
});
</script>

<template>
    <svg
        :width="size"
        :height="size"
        viewBox="0 0 11 11"
        class="bg-white p-1.5 rounded-lg border border-slate-200 inline-block"
        role="img"
        :aria-label="`QR ${value}`"
    >
        <rect width="11" height="11" fill="#ffffff" />
        <template v-for="(cell, idx) in cells" :key="idx">
            <rect v-if="cell.on" :x="cell.c" :y="cell.r" width="0.92" height="0.92" fill="#0F172A" />
        </template>
    </svg>
</template>


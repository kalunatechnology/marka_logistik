<script setup>
import { bool } from 'vue-types'
defineProps({ isActive: bool().def(false) })
</script>

<template>
    <svg class="w-[18px] h-[18px] shrink-0 transition-colors" :class="isActive ? 'text-white' : 'text-white/75'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
        <path d="m3.3 7 8.7 5 8.7-5" />
        <path d="M12 22V12" />
    </svg>
</template>

<script setup>
import { bool } from 'vue-types'
defineProps({ isActive: bool().def(false) })
</script>

<template>
    <svg class="w-[18px] h-[18px] shrink-0 transition-colors" :class="isActive ? 'text-white' : 'text-white/75'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
        <path d="M14 2v4a2 2 0 0 0 2 2h4" />
        <path d="M10 9H8" />
        <path d="M16 13H8" />
        <path d="M16 17H8" />
    </svg>
</template>

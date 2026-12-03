<script setup>
import { bool } from 'vue-types'
defineProps({ isActive: bool().def(false) })
</script>

<template>
    <svg class="w-[18px] h-[18px] shrink-0 transition-colors" :class="isActive ? 'text-white' : 'text-white/75'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
        <path d="M12 9v4" />
        <path d="M12 17h.01" />
    </svg>
</template>

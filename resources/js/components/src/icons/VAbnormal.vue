<script setup>
import { bool } from 'vue-types'
defineProps({
    isActive: bool().def(false)
})
</script>

<template>
    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"
        class="transition-colors" :class="isActive ? 'text-white' : 'text-slate-400 group-hover:text-blue-400'">
        <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
    </svg>
</template>


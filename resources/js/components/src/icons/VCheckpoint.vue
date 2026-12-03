<script setup>
import { bool } from 'vue-types'
defineProps({
    isActive: bool().def(false)
})
</script>

<template>
    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"
        class="transition-colors" :class="isActive ? 'text-white' : 'text-slate-400 group-hover:text-blue-400'">
        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 0 1 0-5 2.5 2.5 0 0 1 0 5z"/>
    </svg>
</template>


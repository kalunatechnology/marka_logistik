<script setup>
import { bool } from 'vue-types'
defineProps({
    isActive: bool().def(false)
})
</script>

<template>
    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"
        class="transition-colors" :class="isActive ? 'text-white' : 'text-slate-400 group-hover:text-blue-400'">
        <path d="M1 8h2v2H1V8zm-1 4h5v2H0v-2zm2 4h4v2H2v-2zm18-8h-3V4H7c-1.1 0-2 .9-2 2v2h11v5h4l3 4v4h-2c0 1.66-1.34 3-3 3s-3-1.34-3-3h-4c0 1.66-1.34 3-3 3s-3-1.34-3-3H6v-3H4v5c0 1.1.9 2 2 2h1.18c.41 1.16 1.52 2 2.82 2s2.41-.84 2.82-2h4.36c.41 1.16 1.52 2 2.82 2s2.41-.84 2.82-2H22c1.1 0 2-.9 2-2v-6l-4-5z"/>
    </svg>
</template>


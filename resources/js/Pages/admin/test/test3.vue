<script>
export default {
    layout: AppLayout
}
</script>
<script setup>
import { array, object } from 'vue-types';
import AppLayout from '@/layouts/apps.vue';

const props = defineProps({
    filter: object(),
    query: array(),
    modules: array()
})
</script>

<template>
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">Test 3</h1>
    </div>
</template>

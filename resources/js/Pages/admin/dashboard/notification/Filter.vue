<script setup>
import { ref } from "vue"
import dayjs from "dayjs"
import { any } from "vue-types";
import VFilter from '@/components/VFilter/index.vue';
import VSelect from "@/components/VSelect/index.vue";

// import
const filter = ref({})

const props = defineProps({
    additional: any()
})


const applyFilter = () => {
    emit('apply', filter.value)
}

const clearFilter = () => {
    filter.value = ref({})
    emit('clear', filter.value)
}

const status = [
    { id: 1, label: "Expired", value: "habis" },
    { id: 2, label: "Hampir Expired", value: "hampir_habis" },

];

const emit = defineEmits(['apply', 'clear'])
</script>

<template>
    <!-- Filter Section -->
    <VFilter align="right" @apply="applyFilter" @clear="clearFilter">
        <div class="grid grid-cols-1 gap-3 px-4 pb-4 pt-1.5">
            <div>
                <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                    Pilih Status
                </div>

                <VSelect placeholder="Pilih Status" :required="true" v-model="filter.status" :options="status" />
            </div>
        </div>
    </VFilter>
</template>

<script setup>
import { object } from "vue-types";

const props = defineProps({
    pagination: object(),
});
const emit = defineEmits(["next", "previous"]);
</script>

<template>
    <div
        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
        v-if="pagination"
    >
        <nav class="sm:order-1" role="navigation" aria-label="Navigation">
            <ul class="flex items-center justify-center gap-2">
                <li>
                    <button
                        type="button"
                        name="previous"
                        class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-200 bg-white transition"
                        :class="
                            pagination.current_page == 1
                                ? 'cursor-not-allowed text-slate-300 bg-slate-50'
                                : 'hover:border-slate-300 hover:bg-slate-50 text-slate-700 cursor-pointer'
                        "
                        :disabled="pagination.current_page == 1"
                        @click="pagination.current_page != 1 && $emit('previous')"
                    >
                        ← Previous
                    </button>
                </li>
                <li>
                    <button
                        type="button"
                        name="next"
                        class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-200 bg-white transition"
                        :class="
                            pagination.current_page == pagination.total_pages
                                ? 'cursor-not-allowed text-slate-300 bg-slate-50'
                                : 'hover:border-slate-300 hover:bg-slate-50 text-slate-700 cursor-pointer'
                        "
                        :disabled="pagination.current_page == pagination.total_pages"
                        @click="pagination.current_page != pagination.total_pages && $emit('next')"
                    >
                        Next →
                    </button>
                </li>
            </ul>
        </nav>
        <div
            class="text-xs text-slate-500 text-center sm:text-left"
            v-if="pagination.total > 0"
            id="label-pagination"
        >
            Showing
            <span class="font-semibold text-slate-700">{{
                pagination.current_page == 1
                    ? 1
                    : (pagination.current_page - 1) * pagination.per_page + 1
            }}</span>
            to
            <span class="font-semibold text-slate-700">{{
                pagination.current_page == pagination.total_pages
                    ? (pagination.current_page - 1) * pagination.per_page + pagination.count
                    : pagination.current_page * pagination.per_page
            }}</span>
            of
            <span class="font-semibold text-slate-700">{{ pagination.total }}</span>
            results
        </div>
        <div
            class="text-xs text-slate-500 text-center sm:text-left"
            v-else
            id="not-found-data"
        >
            Showing <span class="font-semibold text-slate-700">0</span> to
            <span class="font-semibold text-slate-700">0</span> of
            <span class="font-semibold text-slate-700">0</span> results
        </div>
    </div>
</template>

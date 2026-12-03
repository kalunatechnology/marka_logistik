<script setup>
import { array, bool, string } from "vue-types";
const props = defineProps({
    heads: array().isRequired,
    isLoading: bool().def(false),
    freezeTable: bool().def(false),
    withScrollbar: bool().def(false),
    wrapperClass: string(),
});
</script>

<template>
    <div class="w-full min-w-0 overflow-y-visible">
        <!-- Table -->
        <div
            class="w-full px-3 overflow-x-auto"
            :class="[
                { 'no-scrollbar': withScrollbar },
                { 'min-h-[40vh] sm:min-h-[50vh]': isLoading },
                { 'freeze-table': freezeTable },
                wrapperClass,
            ]"
        >
            <table
                class="relative w-full table-auto"
                :class="[
                    { 'min-h-[40vh] sm:min-h-[50vh]': isLoading },
                    { 'border-separate border-spacing-0': freezeTable },
                ]"
            >
                <!-- Table header -->
                <thead
                    class="text-xs font-semibold capitalize text-slate-500 bg-[#F8FAFC] border-t border-b border-slate-200"
                    :class="{ header: freezeTable }"
                >
                    <tr>
                        <th
                            v-for="(head, index) in heads"
                            :key="index"
                            class="h-10 px-4 border-t border-b whitespace-nowrap border-slate-200"
                            :class="{
                                'fixed-header': freezeTable && index === 0,
                            }"
                        >
                            <div
                                class="font-semibold text-left"
                                :class="{
                                    '!text-center': freezeTable && index > 0,
                                }"
                            >
                                {{ head }}
                            </div>
                        </th>
                    </tr>
                </thead>
                <!-- Table body -->
                <tbody
                    class="text-sm text-slate-600 font-normal min-h-[40%] divide-y divide-slate-200 border-b border-slate-200"
                >
                    <slot></slot>
                </tbody>
            </table>
        </div>
    </div>
</template>

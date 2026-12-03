<script>
export default {
    name: "WelcomeBanner",
};
</script>

<script setup>
import { object } from "vue-types";
import { ref, onMounted, watchEffect } from "vue";

const greeting = ref("");

const getGreeting = () => {
    const now = new Date();
    const hour = now.getHours();

    if (hour >= 0 && hour < 12) {
        greeting.value = "Good morning";
    } else if (hour >= 12 && hour < 18) {
        greeting.value = "Good afternoon";
    } else {
        greeting.value = "Good night";
    }
};

const props = defineProps({
    user: object().def({}),
});

watchEffect(() => {
    getGreeting();
});

onMounted(() => {
    getGreeting();
});
</script>

<template>
    <div
        class="relative p-5 mb-6 overflow-hidden rounded-xl sm:p-6 text-white shadow-card-md"
        style="background: linear-gradient(90deg, #0876CD 0%, #163D64 100%);"
    >
        <!-- Background illustration -->
        <div class="absolute top-0 right-0 hidden mr-8 -mt-4 pointer-events-none xl:block opacity-20" aria-hidden="true">
            <svg width="260" height="150" viewBox="0 0 260 150" fill="none">
                <circle cx="200" cy="40" r="80" fill="#BAE6FD" />
                <circle cx="110" cy="110" r="60" fill="#FFFFFF" />
            </svg>
        </div>

        <!-- Content -->
        <div class="relative">
            <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-semibold text-sky-100 mb-2">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                Marka Logistik Command Center
            </div>
            <h1 class="mb-1 text-2xl font-bold md:text-3xl text-white">
                {{ greeting }}, {{ user.name }}. 👋
            </h1>
            <p class="text-sm text-sky-100">
                Pantau pergerakan armada, kesiapan unit, dan status pengiriman Marka Logistik hari ini.
            </p>
        </div>
    </div>
</template>

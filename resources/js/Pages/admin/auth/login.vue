<script>
import AuthLayout from "@/layouts/auth.vue";
export default {
    layout: AuthLayout,
};
</script>
<script setup>
import axios from "axios";
import { string } from "vue-types";
import { notify } from "notiwind";
import { ref, reactive } from "vue";
import { Link, Head } from "@inertiajs/vue3";

const show = ref(false);
const form = reactive({
    email: "",
    password: "",
});
const isLoading = ref(false);

const login = async () => {
    isLoading.value = true;
    axios
        .post(route("login"), form)
        .then(() => {
            window.location.reload();
        })
        .catch((err) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: err.response?.data?.message || "Email atau password tidak sesuai.",
                },
                2500
            );
        })
        .finally(() => (isLoading.value = false));
};

const props = defineProps({
    title: string(),
});
</script>

<template>
    <Head :title="title"></Head>
    <div class="w-full flex flex-col gap-5 pb-1">
        <h1 class="text-2xl sm:text-[32px] leading-none font-bold text-[#0876CD] tracking-tight">
            Log In
        </h1>

        <form @submit.prevent="login" class="flex flex-col gap-5">
            <div class="flex flex-col gap-2">
                <label class="text-xs font-medium text-[#163D64]">
                    Your Email
                </label>
                <input
                    type="email"
                    v-model="form.email"
                    placeholder="Email"
                    autocomplete="username"
                    required
                    class="w-full h-[46px] rounded-[12px] bg-[#F5F5F5] border border-[#E2E8F0] px-4 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#163D64] focus:ring-2 focus:ring-[#0876CD]/15 transition"
                />
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-xs font-medium text-[#163D64]">
                    Password
                </label>
                <div class="relative flex items-center">
                    <input
                        :type="show ? 'text' : 'password'"
                        v-model="form.password"
                        placeholder="Password"
                        autocomplete="current-password"
                        required
                        class="w-full h-[46px] rounded-[12px] bg-[#F5F5F5] border border-[#E2E8F0] px-4 pr-11 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#163D64] focus:ring-2 focus:ring-[#0876CD]/15 transition"
                    />
                    <button
                        type="button"
                        @click="show = !show"
                        class="absolute right-3 text-slate-400 hover:text-slate-600 p-1 cursor-pointer"
                        tabindex="-1"
                        :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                    >
                        <svg v-if="!show" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                            <line x1="1" y1="1" x2="23" y2="23" />
                        </svg>
                        <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-end">
                <Link
                    :href="route('showlinkrequestform')"
                    class="text-xs font-medium text-slate-500 hover:text-[#0876CD] transition"
                >
                    Lupa Password?
                </Link>
            </div>

            <button
                type="submit"
                :disabled="isLoading"
                class="w-full h-[48px] rounded-[12px] text-white font-medium text-sm transition-all duration-200 flex items-center justify-center cursor-pointer shadow-xs"
                :class="isLoading ? 'bg-[#1E293B]' : 'bg-[#0876CD] hover:bg-[#163D64] active:scale-[0.995]'"
            >
                <span v-if="isLoading" class="h-1.5 w-8 bg-white rounded-full animate-pulse"></span>
                <span v-else>Log In</span>
            </button>
        </form>
    </div>
</template>

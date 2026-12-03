<template>
    <Head :title="title"></Head>
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-2 sm:mb-3">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            {{
                additional.delivery.data.status === "assigned"
                    ? "Penugasan"
                    : ""
            }}

            Pengiriman
        </h1>

        <p
            class="text-md md:text-2xl font-medium capitalize"
            :class="{
                'text-yellow-600':
                    additional.delivery.data.status === 'assigned',
                'text-yellow-500':
                    additional.delivery.data.status === 'on_the_way',
                'text-teal-500':
                    additional.delivery.data.status === 'completed',
            }"
        >
            {{
                additional.delivery.data.status === "assigned"
                    ? "Ditugaskan"
                    : props.additional.delivery.data.status === "on_the_way"
                    ? "Sedang Dalam Perjalanan"
                    : "Selesai"
            }}
        </p>
    </div>

    <div
        v-if="
            additional.delivery.data.status !== 'completed' &&
            ((lastDeliveryPool.status_pool && lastDeliveryPool.pool_type === 'pulang') ||
                ((additional.delivery.data.trip_type === 'one_way' ||
                    additional.delivery.data.completion_trigger === 'ON_LAST_UNLOAD_POD') &&
                    (additional.delivery.data.delivery_pools || []).some(
                        (p) => p.pool_type === 'unloading' && (p.status_pool || p.stop_status === 'completed')
                    )))
        "
        class="px-4 py-3 mb-4 text-sm border rounded-xl bg-amber-50 border-amber-200 text-amber-800 shadow-sm"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 w-full">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <svg
                    class="w-5 h-5 shrink-0 fill-current text-amber-500"
                    viewBox="0 0 16 16"
                >
                    <path
                        d="M8 0C3.6 0 0 3.6 0 8s3.6 8 8 8 8-3.6 8-8-3.6-8-8-8zm0 12c-.6 0-1-.4-1-1s.4-1 1-1 1 .4 1 1-.4 1-1 1zm1-3H7V4h2v5z"
                    />
                </svg>
                <p class="font-medium leading-relaxed">
                    Armada telah sampai ke Garasi, dan pengiriman telah
                    selesai, silahkan konfirmasi status perjalanan /
                    pengiriman kepada admin.
                </p>
            </div>
            <div class="shrink-0">
                <VButton
                    label="Konfirmasi!"
                    type="primary"
                    @click="openAlert = true"
                />
            </div>
        </div>
    </div>
    <div class="mb-8 bg-white rounded-sm shadow-lg">
        <div class="flex flex-col lg:flex-row md:-mr-px">
            <VSidebarDetailDelivery :module="additional.menu" />
            <!-- xl:w-[calc(100%-240px)] -->
            <div class="flex-1 w-full">
                <!-- Slot Content -->
                <slot />
            </div>
        </div>
    </div>

    <VAlert
        :open-dialog="openAlert"
        @closeAlert="openAlert = false"
        type="warning"
        headerLabel="Anda Yakin Pengiriman Telah Selesai ?"
        content-label="Konfirmasi bahwa pengiriman telah selesai dan armada telah kembali ke garasi."
        close-label="Cancel"
        submit-label="Selesaikan Perjalanan"
        @submitAlert="submitCompleteDelivery"
    />
</template>

<script setup>
import axios from "axios";
import { ref } from "vue";
import { object, string, array } from "vue-types";
import { Head } from "@inertiajs/vue3";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VSidebarDetailDelivery from "@/components/VSidebarDetailDelivery/index.vue";
import VButton from "@/components/VButton/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import { notify } from "notiwind";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    title: string(),
    breadcrumb: array(),
    additional: object(),
});

const openAlert = ref(false);
const isLoading = ref(false);

const lastDeliveryPool =
    props.additional.delivery.data.delivery_pools[
        props.additional.delivery.data.delivery_pools.length - 1
    ];

const submitCompleteDelivery = () => {
    isLoading.value = true;
    axios
        .post(
            route("deliveries.completed", {
                id: props.additional.delivery.data.id,
            })
        )
        .then((res) => {
            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.message,
                },
                2500
            );

            window.location.reload();
        })
        .catch((res) => {
            const result = res.response.data;
            const metaError = res.response.data.meta?.error;
            if (result.hasOwnProperty("errors")) {
                formError.value = ref({});
                Object.keys(result.errors).map((key) => {
                    formError.value[key] = result.errors[key].toString();
                });
            }

            if (metaError) {
                notify(
                    {
                        type: "error",
                        group: "top",
                        text: metaError,
                    },
                    2500
                );
            } else {
                notify(
                    {
                        type: "error",
                        group: "top",
                        text: result.message,
                    },
                    2500
                );
            }
        })
        .finally(() => {
            isLoading.value = false;
            openAlert.value = false;
        });
};
</script>

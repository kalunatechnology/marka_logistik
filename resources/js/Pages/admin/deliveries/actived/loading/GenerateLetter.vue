<script setup>
import { object } from "vue-types";
import { defineProps, onMounted, ref } from "vue";
const props = defineProps({
    additional: object(),
});

const carUnits = ref([]);

const carUnitFormatData = async () => {
    const units = props.additional.loading_detail.data.units;

    // loop 8x to get 8 car units

    for (let i = 0; i < 8; i++) {
        if (units[i]) {
            carUnits.value.push(units[i]);
        } else {
            carUnits.value.push({
                car: {
                    name: null,
                    type: null,
                    color: null,
                },
                chassis_number: null,
            });
        }
    }
};

onMounted(async () => {
    await carUnitFormatData();

    // open print javascript
    window.print();
});
</script>

<template>
    <div>
        <header class="flex justify-center">
            <h1 class="text-xl font-semibold uppercase">
                Surat Jalan Kendaraan Baru
            </h1>
        </header>
        <div class="mt-2">
            <table class="w-full">
                <tr>
                    <td class="flex w-full border-2">
                        <div class="flex w-full">
                            <div class="w-1/2 p-1 border-e-2">
                                <div class="flex items-center justify-between">
                                    <table class="w-full text-sm">
                                        <tr>
                                            <td class="w-1/6">No. SJKB</td>
                                            <td class="">
                                                :
                                                {{
                                                    additional.loading_detail
                                                        .data
                                                        .travel_letter_number
                                                }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="w-1/6">Pembuat</td>
                                            <td class="">:
                                                {{ additional.loading_detail
                                                    .data
                                                    .author }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="w-1/6">Pengirim</td>
                                            <td class="">
                                                :
                                                {{
                                                    additional.delivery.data
                                                        .destination_loading
                                                }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="w-1/6">Tujuan</td>
                                            <td class="">
                                                :
                                                {{
                                                    additional.delivery.data
                                                        .destination_unloading
                                                }}
                                            </td>
                                        </tr>
                                    </table>
                                    <div>
                                        <QRCode :value="`sjkb-${additional.loading_detail.data.travel_letter_number}`"
                                            :options="{ width: 90 }" />
                                    </div>
                                </div>
                            </div>
                            <div class="w-1/2 p-1">
                                <table class="w-1/2 text-sm">
                                    <tr>
                                        <td class="w-1/3">Tgl Jam</td>
                                        <td class="">
                                            :
                                            {{
                                                additional.loading_detail.data
                                                    .created_at
                                            }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="w-1/3">No. Pol</td>
                                        <td class="">
                                            :
                                            {{
                                                additional.delivery.data.trailer
                                                    .plate_number
                                            }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="w-1/3">Pengemudi</td>
                                        <td class="">
                                            :
                                            {{
                                                additional.delivery.data
                                                    .driver_name
                                            }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="w-1/3">Moda</td>
                                        <td class="">: Car Carrier Trip</td>
                                    </tr>
                                    <tr>
                                        <td class="w-1/3">Vendor</td>
                                        <td class="">: PT. Marka Logistik</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="border-b-2 border-s-2">
            <div class="flex">
                <div class="w-1/2">
                    <div class="flex gap-2 flex-cols border-e-2" v-for="(data, index) in carUnits.slice(0, 4)"
                        :key="index">
                        <div class="self-center w-10 text-center">
                            {{ index + 1 }}
                        </div>
                        <div class="flex gap-4 px-1 py-1 border-s-2">
                            <div class="size-20">
                                <QRCode v-if="data.chassis_number" :value="data.chassis_number" :options="{
                                    width: 80,
                                }" />
                            </div>
                            <div v-if="data.chassis_number" class="text-sm -space-y-0.5 bg-slate-100">
                                <h1 class="font-bold">
                                    {{ data.chassis_number }}
                                </h1>
                                <p>
                                    {{ data.car.name }}
                                </p>
                                <p>
                                    {{ data.car.type ?? "-" }}
                                </p>
                                <p>
                                    {{ data.car.color ?? "-" }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="w-1/2">
                    <div class="flex gap-2 flex-cols border-e-2" v-for="(data, index) in carUnits.slice(4, 8)"
                        :key="index">
                        <div class="self-center w-10 text-center">
                            {{ index + 5 }}
                        </div>
                        <div class="flex gap-5 px-1 py-1 border-s-2">
                            <div class="size-20">
                                <QRCode v-if="data.chassis_number" :value="data.chassis_number" :options="{
                                    width: 80,
                                }" />
                            </div>
                            <div v-if="data.chassis_number" class="text-sm -space-y-0.5 bg-slate-100">
                                <h1 class="font-bold">
                                    {{ data.chassis_number }}
                                </h1>
                                <p>
                                    {{ data.car.name }}
                                </p>
                                <p>
                                    {{ data.car.type ?? "-" }}
                                </p>
                                <p>
                                    {{ data.car.color ?? "-" }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="p-1 border-b-2 border-x-2">
            <p class="h-14">
                <label>Catatan:</label>
            </p>
        </div>
    </div>
</template>

<template>
    <div class="!font-tinos border-b-2 py-3 border-b-black w-full min-h-10 flex justify-around items-center">
        <img src="/brand/marka-logo-blue.png" alt="logo" class="w-28" />
        <div class="text-center">
            <h1 class="text-xl font-semibold">SURAT TUGAS</h1>
            <h2 class="text-base font-semibold">PT. BAHTERA SAPTA PERMATA</h2>
            <p class="text-sm">
                JL. Puspowomo Tengah No.25, Salamanmloyo, Kec. Semarang Barat,
                <br />
                Kota Semarang, Jawa Tengah 50149
            </p>
        </div>
        <div>
            <table class="border border-black">
                <thead>
                    <tr class="border-b border-black">
                        <th class="px-3 py-1">Tujuan Rute</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="px-3 py-1 text-center">{{ delivery.data.route_code }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5 !font-tinos flex items-center justify-between">
        <div class="flex items-start gap-10 p-1">
            <table class="text-sm">
                <tr>
                    <td class="pr-3">No. Penugasan/Delivery</td>
                    <td class="">: {{ delivery.data.delivery_number }}</td>
                </tr>
                <tr>
                    <td class="pr-3">Jadwal Penugasan</td>
                    <td class="">: {{ delivery.data.delivery_date }}</td>
                </tr>
                <tr>
                    <td class="pr-3">Waktu Keberangkatan</td>
                    <td class="">: {{ delivery.data.start_date }}</td>
                </tr>
                <tr>
                    <td class="pr-3">Driver</td>
                    <td class="">: {{ delivery.data.driver_name }}</td>
                </tr>
                <tr>
                    <td class="pr-3">Asisten</td>
                    <td class="">
                        : {{ delivery.data.assistant_driver_name }}
                    </td>
                </tr>
            </table>
            <table class="text-sm">
                <tr>
                    <td class="pr-3">No. Polis Armada</td>
                    <td class="">: {{ delivery.data.trailer.plate_number }}</td>
                </tr>
                <tr>
                    <td class="pr-3">Tujuan Loading</td>
                    <td class="">: {{ delivery.data.destination_loading }}</td>
                </tr>
                <tr>
                    <td class="pr-3">Tujuan Unloading</td>
                    <td class="">
                        : {{ delivery.data.destination_unloading }}
                    </td>
                </tr>
            </table>
        </div>
        <div class="p-1">
            <QRCode :value="`delivery-${delivery.data.delivery_number}`" :options="{ width: 90 }" />
        </div>
    </div>

    <div class="!font-tinos px-5">
        <h3 class="text-lg font-semibold text-center">CEK KESEHATAN</h3>
        <table class="w-full mt-3 border border-black">
            <thead>
                <tr class="border-b border-black">
                    <th class="px-3 py-1 text-sm uppercase border-black border-x" colspan="2">
                        Cek Tensi
                    </th>
                    <th class="px-3 py-1 text-sm uppercase border-black border-x" colspan="2">
                        Suhu Tubuh
                    </th>
                    <th class="px-3 py-1 text-sm uppercase border-black border-x" colspan="2">
                        Test Alkohol
                    </th>
                    <th class="px-3 py-1 text-sm uppercase border-black border-x" colspan="2">
                        Ready2Drive
                    </th>
                </tr>
                <tr class="border-b border-black">
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Driver
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Asisten
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Driver
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Asisten
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Driver
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Asisten
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Driver
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Asisten
                    </td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_driver_checked
                                .blood_pressure_sistolik
                        }}
                        /
                        {{
                            delivery.data.log_driver_checked
                                .blood_pressure_diastolik
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_assistant_driver_checked
                                .blood_pressure_sistolik
                        }}
                        /
                        {{
                            delivery.data.log_assistant_driver_checked
                                .blood_pressure_diastolik
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{ delivery.data.log_driver_checked.temperature }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_assistant_driver_checked
                                .temperature
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_driver_checked.alcohol
                                ? "NG"
                                : "OK"
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_assistant_driver_checked.alcohol
                                ? "NG"
                                : "OK"
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{ delivery.data.log_driver_checked.responsibility }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_assistant_driver_checked
                                .responsibility
                        }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="mt-3 !font-tinos px-5">
        <h3 class="text-lg font-semibold text-center">CEK KESIAPAN APD</h3>
        <table class="w-full mt-3 border border-black">
            <thead>
                <tr class="border-b border-black">
                    <th class="px-3 py-1 text-sm uppercase border-black border-x" colspan="2">
                        Seragam
                    </th>
                    <th class="px-3 py-1 text-sm uppercase border-black border-x" colspan="2">
                        Sarung Tangan
                    </th>
                    <th class="px-3 py-1 text-sm uppercase border-black border-x" colspan="2">
                        Helm
                    </th>
                    <th class="px-3 py-1 text-sm uppercase border-black border-x" colspan="2">
                        Sepatu
                    </th>
                </tr>
                <tr class="border-b border-black">
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Driver
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Asisten
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Driver
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Asisten
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Driver
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Asisten
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Driver
                    </td>
                    <td class="px-3 py-1 text-sm text-center uppercase border-black border-x">
                        Asisten
                    </td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_driver_checked.uniform
                                ? "OK"
                                : "NG"
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_assistant_driver_checked.uniform
                                ? "OK"
                                : "NG"
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_driver_checked.glove ? "OK" : "NG"
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_assistant_driver_checked.glove
                                ? "OK"
                                : "NG"
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{ delivery.data.log_driver_checked.helm ? "OK" : "NG" }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_assistant_driver_checked.helm
                                ? "OK"
                                : "NG"
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_driver_checked.shoes ? "OK" : "NG"
                        }}
                    </td>
                    <td class="px-3 py-1 text-center border-black border-x">
                        {{
                            delivery.data.log_assistant_driver_checked.shoes
                                ? "OK"
                                : "NG"
                        }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mt-3 !font-tinos px-5 flex item-center justify-between">
        <p class="w-1/3 h-32 p-2 border border-black">Catatan :</p>

        <div>
            <table class="w-full border border-black">
                <thead>
                    <tr class="border-b border-black">
                        <th class="px-10 py-1 text-xs uppercase border-black border-x">
                            Driver
                        </th>
                        <th class="px-10 py-1 text-xs uppercase border-black border-x">
                            Supervisor
                        </th>
                        <th class="px-10 py-1 text-xs uppercase border-black border-x">
                            Security
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="py-1 text-center border-black border-x">
                            <br />
                            <br />
                            <br />
                        </td>
                        <td class="py-1 text-center border-black border-x">
                            <br />
                            <br />
                            <br />
                        </td>
                        <td class="py-1 text-center border-black border-x">
                            <br />
                            <br />
                            <br />
                        </td>
                    </tr>
                    <tr>
                        <td class="py-1 text-center border border-black">
                            <br />
                        </td>
                        <td class="py-1 text-center border border-black">
                            <br />
                        </td>
                        <td class="py-1 text-center border border-black">
                            <br />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { onMounted } from "vue";
import { object } from "vue-types";

const props = defineProps({
    delivery: object(),
});
onMounted(async () => {
    // open print javascript
    window.print();
});
</script>

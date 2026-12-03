<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { computed } from "vue";
import { Head } from "@inertiajs/vue3";
import { object, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";
import ColdChainDashboard from "./ColdChainDashboard.vue";
import WarehouseDistDashboard from "./WarehouseDistDashboard.vue";
import CorporateAssetDashboard from "./CorporateAssetDashboard.vue";
import MovementControlTowerDashboard from "./MovementControlTowerDashboard.vue";

const props = defineProps({
    title: string(),
    additional: object(),
});

const componentMap = {
    ColdChainDashboard,
    WarehouseDistDashboard,
    CorporateAssetDashboard,
    MovementControlTowerDashboard,
};

const activeComponent = computed(() => {
    const key = props.additional?.experience?.default_dashboard_component || "MovementControlTowerDashboard";
    return componentMap[key] || MovementControlTowerDashboard;
});
</script>

<template>
    <Head :title="props.title" />
    <component :is="activeComponent" :additional="props.additional" />
</template>

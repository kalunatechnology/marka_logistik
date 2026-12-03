import { defineComponent, h, computed } from "vue";

function createChartComponent(kind) {
    return defineComponent({
        name: `Marka${kind}Chart`,
        props: {
            data: { type: Object, default: () => ({ labels: [], datasets: [] }) },
            options: { type: Object, default: () => ({}) },
        },
        setup(props) {
            const labels = computed(() => props.data?.labels || []);
            const datasets = computed(() => props.data?.datasets || []);
            const maxVal = computed(() => {
                let m = 1;
                datasets.value.forEach((ds) => {
                    (ds.data || []).forEach((v) => {
                        const n = Number(v) || 0;
                        if (n > m) m = n;
                    });
                });
                return m;
            });

            return () => {
                const ds0 = datasets.value[0] || { data: [], label: "" };
                const vals = ds0.data || [];
                if (!labels.value.length) {
                    return h("div", { class: "flex items-center justify-center h-48 text-xs text-slate-400" }, "Belum ada data grafik");
                }

                return h("div", { class: "w-full space-y-2 py-2" }, [
                    h(
                        "div",
                        { class: "flex items-end gap-2 h-44 px-2 pt-4 pb-1 border-b border-slate-200" },
                        labels.value.map((lbl, idx) => {
                            const val = Number(vals[idx]) || 0;
                            const pct = Math.max(4, Math.round((val / maxVal.value) * 100));
                            return h(
                                "div",
                                {
                                    key: idx,
                                    class: "flex-1 flex flex-col items-center justify-end h-full group min-w-0",
                                    title: `${lbl}: ${val}`,
                                },
                                [
                                    h(
                                        "span",
                                        { class: "text-[10px] font-semibold text-slate-600 mb-1" },
                                        String(val)
                                    ),
                                    h("div", {
                                        class: "w-full max-w-[36px] rounded-t-md bg-gradient-to-t from-[#163D64] to-[#0876CD] transition-all duration-300 group-hover:brightness-110",
                                        style: { height: `${pct}%` },
                                    }),
                                ]
                            );
                        })
                    ),
                    h(
                        "div",
                        { class: "flex items-center gap-2 px-2" },
                        labels.value.map((lbl, idx) =>
                            h(
                                "div",
                                {
                                    key: idx,
                                    class: "flex-1 text-center text-[10px] text-slate-500 truncate",
                                    title: String(lbl),
                                },
                                String(lbl)
                            )
                        )
                    ),
                ]);
            };
        },
    });
}

export const Bar = createChartComponent("Bar");
export const Line = createChartComponent("Line");
export const Doughnut = createChartComponent("Doughnut");
export const Pie = createChartComponent("Pie");
export default { Bar, Line, Doughnut, Pie };


export const Chart = function () {
    return {
        destroy: () => {},
        update: () => {},
        resize: () => {},
        data: { datasets: [] },
    };
};
Chart.register = () => {};

export const registerables = [];
export const Title = {};
export const Tooltip = {};
export const Legend = {};
export const BarController = {};
export const LineController = {};
export const DoughnutController = {};
export const PieController = {};
export const BarElement = {};
export const LineElement = {};
export const PointElement = {};
export const ArcElement = {};
export const CategoryScale = {};
export const LinearScale = {};
export const TimeScale = {};
export const TimeSeriesScale = {};
export const Filler = {};
export const SubTitle = {};
export default Chart;

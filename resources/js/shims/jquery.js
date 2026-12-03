const jq = () => ({
    on: () => jq(),
    off: () => jq(),
    ready: (fn) => { if (typeof fn === "function") fn(); },
});
export default jq;


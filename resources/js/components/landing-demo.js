/* Mini-demo interativo da landing (v4): três produtos reais do seeder que
   somam num total vivo, com a contagem e o filete mel do PDV. */

const DEMO_CENTS = {
    1: 650,
    6: 700,
    11: 450,
};

export const landingDemo = () => ({
    picks: {},

    add(id) {
        this.picks[id] = (this.picks[id] || 0) + 1;
    },

    qty(id) {
        return this.picks[id] || 0;
    },

    get totalCents() {
        return Object.entries(this.picks).reduce(
            (sum, [id, qty]) => sum + (DEMO_CENTS[Number(id)] || 0) * qty,
            0,
        );
    },

    reset() {
        this.picks = {};
    },
});

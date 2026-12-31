import { reactive } from "vue/dist/vue.esm-bundler";

/**
 * Where the shopper's answers are kept in this browser.
 */
const STORAGE_KEY = "aquascape:tank";

/**
 * How much light each answer gives, on the same scale as the options of a plant's light attribute.
 */
const LIGHT = { low: 0, medium: 1, high: 2 };

/**
 * Read the saved answers, or none when the browser holds nothing readable.
 */
const read = () => {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
    } catch {
        return {};
    }
};

export default {
    install(app) {
        const saved = read();

        const tank = reactive({
            light: saved.light in LIGHT ? saved.light : "low",

            co2: saved.co2 === "added" ? "added" : "none",

            isSet: Boolean(saved.isSet),

            /**
             * Remember the shopper's answers.
             */
            save() {
                this.isSet = true;

                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify({ light: this.light, co2: this.co2, isSet: true }));
                } catch {
                    return;
                }
            },

            /**
             * Say how a plant would do in this tank: `suits`, `helps`, `light`, `co2`, or null when its needs are unknown.
             */
            verdict(needs) {
                if (! needs?.light_level) {
                    return null;
                }

                if (needs.light_level.rank > LIGHT[this.light]) {
                    return "light";
                }

                if (this.co2 === "added") {
                    return "suits";
                }

                return ["suits", "helps", "co2"][needs.co2_need?.rank ?? 0];
            },
        });

        app.config.globalProperties.$tank = tank;
    },
};

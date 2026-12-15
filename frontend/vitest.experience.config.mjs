import { defineConfig } from "vitest/config";

export default defineConfig({
    test: {
        environment: "node",
        include: [
            "src/utils/experienceRules.test.mjs",
            "src/utils/customerJourneyRules.test.mjs",
            "src/utils/operationsWorkflow.test.mjs",
            "src/utils/erpActionCenter.test.mjs",
            "src/utils/walletMoney.test.mjs",
        ],
    },
});
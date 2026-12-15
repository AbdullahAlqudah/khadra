import { defineConfig } from "vitest/config";

export default defineConfig({
    test: {
        environment: "node",
        include: [
            "src/utils/accountNavigation.test.mjs",
            "src/utils/workspaceAccessRules.test.mjs",
        ],
    },
});
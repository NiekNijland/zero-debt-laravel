import react from "@vitejs/plugin-react";
import { fileURLToPath } from "node:url";
import { defineConfig } from "vitest/config";

export default defineConfig({
    plugins: [react()],
    resolve: { alias: { "@": fileURLToPath(new URL("./resources/js", import.meta.url)) } },
    envDir: false,
    test: {
        allowOnly: false,
        passWithNoTests: false,
        expect: { requireAssertions: true },
        restoreMocks: true,
        unstubEnvs: true,
        unstubGlobals: true,
        environment: "jsdom",
        globals: true,
        setupFiles: ["./vitest.setup.ts"],
        include: ["resources/js/**/*.test.{ts,tsx}", "tools/**/*.test.js"],
        coverage: {
            provider: "v8",
            include: ["resources/js/**/*.{ts,tsx}", "tools/**/*.js"],
            exclude: [
                "resources/js/**/*.test.{ts,tsx}",
                "tools/**/*.test.js",
                "resources/js/types/**",
                "resources/js/app.tsx",
            ],
            reporter: ["text-summary", "lcov"],
            reportsDirectory: "build/frontend-coverage",
            thresholds: { statements: 100, branches: 100, functions: 100, lines: 100 },
        },
    },
});

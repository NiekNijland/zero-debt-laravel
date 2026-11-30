import react from "@vitejs/plugin-react";
import laravel from "laravel-vite-plugin";
import { defineConfig } from "vitest/config";

export default defineConfig({
    plugins: [laravel({ input: "resources/js/app.tsx", refresh: true }), react()],
    resolve: { alias: { "@": new URL("./resources/js", import.meta.url).pathname } },
    test: {
        environment: "jsdom",
        globals: true,
        setupFiles: ["./vitest.setup.ts"],
        include: ["resources/js/**/*.test.{ts,tsx}"],
        coverage: {
            provider: "v8",
            include: ["resources/js/**/*.{ts,tsx}"],
            exclude: [
                "resources/js/**/*.test.{ts,tsx}",
                "resources/js/types/**",
                "resources/js/app.tsx",
            ],
            reporter: ["text-summary", "lcov"],
            reportsDirectory: "build/frontend-coverage",
            thresholds: { statements: 100, branches: 100, functions: 100, lines: 100 },
        },
    },
});

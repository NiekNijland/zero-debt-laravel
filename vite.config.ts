import react from "@vitejs/plugin-react";
import laravel from "laravel-vite-plugin";
import { fileURLToPath } from "node:url";
import { defineConfig } from "vite";

export default defineConfig({
    plugins: [laravel({ input: "resources/js/app.tsx", refresh: true }), react()],
    resolve: { alias: { "@": fileURLToPath(new URL("./resources/js", import.meta.url)) } },
});

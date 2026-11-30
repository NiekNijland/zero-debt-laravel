import { createInertiaApp, type ResolvedComponent } from "@inertiajs/react";

import "../css/app.css";

const pages = import.meta.glob<{ default: ResolvedComponent }>([
    "./pages/**/*.tsx",
    "!./pages/**/*.test.tsx",
]);

void createInertiaApp({
    resolve: async (name) => {
        const load = pages[`./pages/${name}.tsx`];

        if (!load) {
            throw new Error(`Inertia page not found: ${name}`);
        }

        const page = await load();

        return page.default;
    },
});

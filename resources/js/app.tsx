import { createInertiaApp, type ResolvedComponent } from "@inertiajs/react";

import { resolvePage } from "@/lib/resolve-page";

import "../css/app.css";

const pages = import.meta.glob<{ default: ResolvedComponent }>([
    "./pages/**/*.tsx",
    "!./pages/**/*.test.tsx",
]);

void createInertiaApp({ resolve: (name) => resolvePage(pages, name) });

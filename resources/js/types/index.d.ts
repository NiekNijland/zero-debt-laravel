import "@inertiajs/core";

import type { Locale } from "@/types/generated";

declare module "@inertiajs/core" {
    export interface InertiaConfig {
        sharedPageProps: {
            locale: Locale;
            translations: Record<string, string>;
        };
    }
}

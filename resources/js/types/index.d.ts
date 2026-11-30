import "@inertiajs/core";

declare module "@inertiajs/core" {
    export interface InertiaConfig {
        sharedPageProps: {
            locale: string;
            translations: Record<string, string>;
        };
    }
}

import { loadOrReload } from "@/lib/lazy-with-reload";

export type PageModules<T> = Readonly<Record<string, () => Promise<{ default: T }>>>;

export const resolvePage = async <T>(modules: PageModules<T>, name: string): Promise<T> => {
    const load = modules[`./pages/${name}.tsx`];

    if (!load) {
        throw new Error(`Inertia page not found: ${name}`);
    }

    const page = await loadOrReload(load);

    return page.default;
};

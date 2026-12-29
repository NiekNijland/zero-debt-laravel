import { type ComponentType, lazy, type LazyExoticComponent } from "react";

const markOf = (chunk: string): string => `chunk-reload:${chunk}`;

let reloading = false;

const claimReload = (chunk: string): boolean => {
    try {
        if (sessionStorage.getItem(markOf(chunk)) !== null) {
            return false;
        }

        sessionStorage.setItem(markOf(chunk), "1");

        return true;
    } catch {
        return false;
    }
};

const release = (chunk: string): void => {
    try {
        sessionStorage.removeItem(markOf(chunk));
    } catch {
        return;
    }
};

const reloadOnce = (chunk: string): void => {
    if (navigator.onLine && claimReload(chunk) && !reloading) {
        reloading = true;
        window.location.reload();
    }
};

export const loadOrReload = async <T>(load: () => Promise<T>): Promise<T> => {
    try {
        const loaded = await load();
        release(load.toString());

        return loaded;
    } catch (error) {
        reloadOnce(load.toString());

        throw error;
    }
};

export const lazyWithReload = <Props extends object>(
    load: () => Promise<{ default: ComponentType<Props> }>
): LazyExoticComponent<ComponentType<Props>> => lazy(() => loadOrReload(load));

export const reloadOnPreloadError = (target: EventTarget): void => {
    target.addEventListener("vite:preloadError", (event) => {
        reloadOnce(String(Reflect.get(event, "payload")));
    });
};

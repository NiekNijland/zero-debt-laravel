import { render, screen } from "@testing-library/react";
import { createElement, Suspense } from "react";

const reload = vi.fn();

const fresh = async () => {
    vi.resetModules();

    return import("@/lib/lazy-with-reload");
};

const gone = () => Promise.reject(new Error("chunk gone"));

const preloadError = (message: string): Event =>
    Object.assign(new Event("vite:preloadError"), { payload: new Error(message) });

describe("lazy loading that survives a release", () => {
    beforeEach(() => {
        sessionStorage.clear();
        reload.mockReset();
        vi.stubGlobal("location", { reload });
    });

    it("renders the component it loads", async () => {
        const { lazyWithReload } = await fresh();
        const Loaded = lazyWithReload(() =>
            Promise.resolve({ default: () => createElement("p", null, "loaded") })
        );

        render(createElement(Suspense, { fallback: null }, createElement(Loaded)));

        await expect(screen.findByText("loaded")).resolves.toBeInTheDocument();
        expect(reload).not.toHaveBeenCalled();
    });

    it("reloads the page once when a chunk is gone, and rejects while it does", async () => {
        const { loadOrReload } = await fresh();

        await expect(loadOrReload(gone)).rejects.toThrow("chunk gone");
        await expect(loadOrReload(gone)).rejects.toThrow("chunk gone");
        expect(reload).toHaveBeenCalledTimes(1);
    });

    it("does not reload again when the reloaded page fails, however late", async () => {
        const before = await fresh();
        await expect(before.loadOrReload(gone)).rejects.toThrow("chunk gone");
        vi.useFakeTimers({ now: Date.now() + 3_600_000 });
        const after = await fresh();

        await expect(after.loadOrReload(gone)).rejects.toThrow("chunk gone");
        expect(reload).toHaveBeenCalledTimes(1);
        vi.useRealTimers();
    });

    it("keeps the mark of a failed chunk when another chunk loads", async () => {
        const before = await fresh();
        await expect(before.loadOrReload(gone)).rejects.toThrow("chunk gone");
        const after = await fresh();

        await expect(after.loadOrReload(() => Promise.resolve("page"))).resolves.toBe("page");
        await expect(after.loadOrReload(gone)).rejects.toThrow("chunk gone");
        expect(reload).toHaveBeenCalledTimes(1);
    });

    it("reloads again for a chunk that loaded in between", async () => {
        const load = vi.fn<() => Promise<string>>();
        load.mockRejectedValueOnce(new Error("chunk gone"));
        load.mockResolvedValueOnce("page");
        load.mockRejectedValueOnce(new Error("gone again"));

        await expect((await fresh()).loadOrReload(load)).rejects.toThrow("chunk gone");
        await expect((await fresh()).loadOrReload(load)).resolves.toBe("page");
        await expect((await fresh()).loadOrReload(load)).rejects.toThrow("gone again");
        expect(reload).toHaveBeenCalledTimes(2);
    });

    it("does not reload while the browser is offline, and does so once it is back", async () => {
        const online = vi.spyOn(navigator, "onLine", "get").mockReturnValue(false);
        const { loadOrReload } = await fresh();

        await expect(loadOrReload(gone)).rejects.toThrow("chunk gone");
        expect(reload).not.toHaveBeenCalled();

        online.mockReturnValue(true);

        await expect(loadOrReload(gone)).rejects.toThrow("chunk gone");
        expect(reload).toHaveBeenCalledTimes(1);
    });

    it("shows the error instead of looping when the browser has no storage", async () => {
        const blocked = () => {
            throw new Error("blocked");
        };
        vi.stubGlobal("sessionStorage", { getItem: blocked, removeItem: blocked });
        const { loadOrReload } = await fresh();

        await expect(loadOrReload(gone)).rejects.toThrow("chunk gone");
        await expect(loadOrReload(() => Promise.resolve("page"))).resolves.toBe("page");
        expect(reload).not.toHaveBeenCalled();
    });

    it("reloads once for a preload error of the bundler", async () => {
        for (const page of [await fresh(), await fresh()]) {
            const target = new EventTarget();
            page.reloadOnPreloadError(target);
            target.dispatchEvent(preloadError("/assets/a.css"));
        }

        expect(reload).toHaveBeenCalledTimes(1);
    });

    it("marks both doors of one failure, so the next page reloads for neither", async () => {
        for (const page of [await fresh(), await fresh()]) {
            const target = new EventTarget();
            page.reloadOnPreloadError(target);
            target.dispatchEvent(preloadError("/assets/a.css"));
            await expect(page.loadOrReload(gone)).rejects.toThrow("chunk gone");
        }

        expect(reload).toHaveBeenCalledTimes(1);
    });
});

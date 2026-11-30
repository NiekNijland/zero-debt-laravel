import { resolvePage } from "@/lib/resolve-page";

describe("resolvePage", () => {
    it("loads the default export of the page module with the name", async () => {
        const modules = { "./pages/page/show.tsx": () => Promise.resolve({ default: "Show" }) };

        await expect(resolvePage(modules, "page/show")).resolves.toBe("Show");
    });

    it("fails for a page that has no module", async () => {
        await expect(resolvePage({}, "page/missing")).rejects.toThrow(
            "Inertia page not found: page/missing"
        );
    });
});

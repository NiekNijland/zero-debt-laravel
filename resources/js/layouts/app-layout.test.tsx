import { render, screen } from "@testing-library/react";

import { AppLayout } from "@/layouts/app-layout";

vi.mock("@/hooks/use-translate", () => ({
    useTranslate: () => (key: string) => `translated ${key}`,
}));

describe("AppLayout", () => {
    it("offers a link past the navigation to the main content", () => {
        render(
            <AppLayout>
                <p>Content</p>
            </AppLayout>
        );

        expect(screen.getByRole("link", { name: "translated ui.skip_to_content" })).toBeVisible();
        expect(screen.getByRole("main")).toHaveTextContent("Content");
    });
});

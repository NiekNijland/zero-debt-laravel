import { render, screen } from "@testing-library/react";

import { useDocumentLanguage } from "@/hooks/use-document-language";
import { AppLayout } from "@/layouts/app-layout";

vi.mock("@/hooks/use-translate", () => ({
    useTranslate: () => (key: string) => `translated ${key}`,
}));
vi.mock("@/hooks/use-document-language", () => ({ useDocumentLanguage: vi.fn() }));

describe("AppLayout", () => {
    it("offers a link past the navigation to the focusable main content", () => {
        render(
            <AppLayout>
                <p>Content</p>
            </AppLayout>
        );

        expect(screen.getByRole("link", { name: "translated ui.skip_to_content" })).toHaveAttribute(
            "href",
            "#content"
        );
        expect(screen.getByRole("main")).toHaveTextContent("Content");
        expect(screen.getByRole("main")).toHaveAttribute("tabindex", "-1");
    });

    it("keeps the language of the document in step with the locale", () => {
        render(<AppLayout>Content</AppLayout>);

        expect(useDocumentLanguage).toHaveBeenCalled();
    });
});

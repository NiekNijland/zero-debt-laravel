import { render, screen } from "@testing-library/react";

import { SkipLink } from "@/components/skip-link";

vi.mock("@/hooks/use-translate", () => ({
    useTranslate: () => (key: string) => `translated ${key}`,
}));

describe("SkipLink", () => {
    it("links to the content with the translated text", () => {
        render(<SkipLink />);

        expect(screen.getByRole("link", { name: "translated ui.skip_to_content" })).toHaveAttribute(
            "href",
            "#content"
        );
    });
});

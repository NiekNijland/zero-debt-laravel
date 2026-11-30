import { render, screen } from "@testing-library/react";

import { LocaleSwitcher } from "@/components/locale-switcher";
import { Locale } from "@/types/generated";

vi.mock("@/hooks/use-translate", () => ({
    useTranslate: () => (key: string) => `translated ${key}`,
}));

describe("LocaleSwitcher", () => {
    const urls = { nl: "/nl/over", en: "/en/about" };

    it("links to the page in every locale", () => {
        render(<LocaleSwitcher current={Locale.EN} urls={urls} />);

        expect(screen.getByRole("link", { name: "translated ui.locale.nl" })).toHaveAttribute(
            "href",
            "/nl/over"
        );
        expect(screen.getByRole("link", { name: "translated ui.locale.en" })).toHaveAttribute(
            "href",
            "/en/about"
        );
    });

    it("marks the current locale", () => {
        render(<LocaleSwitcher current={Locale.NL} urls={urls} />);

        expect(screen.getByRole("link", { name: "translated ui.locale.nl" })).toHaveAttribute(
            "aria-current",
            "page"
        );
        expect(screen.getByRole("link", { name: "translated ui.locale.en" })).not.toHaveAttribute(
            "aria-current"
        );
    });

    it("falls back to the root for a locale without a url", () => {
        render(<LocaleSwitcher current={Locale.EN} urls={{ en: "/en/about" }} />);

        expect(screen.getByRole("link", { name: "translated ui.locale.nl" })).toHaveAttribute(
            "href",
            "/"
        );
    });
});

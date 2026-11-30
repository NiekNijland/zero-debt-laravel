import { render, screen } from "@testing-library/react";

import Show from "@/pages/page/show";
import { Locale, Page } from "@/types/generated";

vi.mock("@inertiajs/react", () => ({
    Head: () => null,
    Link: ({ href, children }: { href: string; children: string }) => <a href={href}>{children}</a>,
    usePage: () => ({ props: { errors: {}, locale: "en", translations: {} } }),
}));

describe("Show", () => {
    it("shows the title as the heading", () => {
        render(
            <Show
                page={Page.ABOUT}
                locale={Locale.EN}
                slug="about"
                title="About this starter"
                urls={{ en: "/en/about", nl: "/nl/over" }}
            />
        );

        expect(screen.getByRole("heading", { name: "About this starter" })).toBeInTheDocument();
    });

    it("wraps itself in the app layout", () => {
        render(Show.layout(<p>Inside</p>));

        expect(screen.getByRole("main")).toHaveTextContent("Inside");
    });
});

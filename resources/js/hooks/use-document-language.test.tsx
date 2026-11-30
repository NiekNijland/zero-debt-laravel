import { usePage } from "@inertiajs/react";
import { renderHook } from "@testing-library/react";

import { useDocumentLanguage } from "@/hooks/use-document-language";
import { Locale } from "@/types/generated";

vi.mock("@inertiajs/react", () => ({ usePage: vi.fn() }));

describe("useDocumentLanguage", () => {
    it("sets the language of the document to the shared locale and follows a change", () => {
        const pageWith = (locale: Locale) =>
            vi
                .mocked(usePage, { partial: true })
                .mockReturnValue({ props: { errors: {}, locale, translations: {} } });

        pageWith(Locale.NL);
        const { rerender } = renderHook(() => {
            useDocumentLanguage();
        });

        expect(document.documentElement.lang).toBe("nl");

        pageWith(Locale.EN);
        rerender();

        expect(document.documentElement.lang).toBe("en");
    });
});

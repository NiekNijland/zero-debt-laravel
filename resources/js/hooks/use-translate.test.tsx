import { usePage } from "@inertiajs/react";
import { renderHook } from "@testing-library/react";

import { useTranslate } from "@/hooks/use-translate";

vi.mock("@inertiajs/react", () => ({ usePage: vi.fn() }));

describe("useTranslate", () => {
    it("reads the text from the shared translations", () => {
        vi.mocked(usePage, { partial: true }).mockReturnValue({
            props: { errors: {}, locale: "nl", translations: { "ui.language": "Taal" } },
        });

        const { result } = renderHook(() => useTranslate());

        expect(result.current("ui.language")).toBe("Taal");
    });
});

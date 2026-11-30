import { translate } from "@/lib/translate";

describe("translate", () => {
    it("returns the text of a known key", () => {
        expect(translate({ "ui.language": "Taal" }, "ui.language")).toBe("Taal");
    });

    it("returns the key itself when the text is missing", () => {
        expect(translate({}, "ui.language")).toBe("ui.language");
    });
});

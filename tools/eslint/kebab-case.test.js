import path from "node:path";

import { RuleTester } from "eslint";
import { describe, expect, it } from "vitest";

import rule from "./kebab-case.js";

RuleTester.describe = describe;
RuleTester.it = (title, run) => {
    it(title, () => {
        expect(run).not.toThrow();
    });
};

const filename = (file) => path.resolve(process.cwd(), file);

new RuleTester({ languageOptions: { sourceType: "module" } }).run("kebab-case", rule, {
    valid: [
        { code: "", filename: filename("resources/js/components/locale-switcher.tsx") },
        { code: "", filename: filename("resources/js/hooks/use-translate.test.tsx") },
        { code: "", filename: filename("resources/js/types/generated.ts") },
        { code: "", filename: filename("resources/js/types/index.d.ts") },
    ],
    invalid: [
        {
            code: "",
            filename: filename("resources/js/components/LocaleSwitcher.tsx"),
            errors: [{ messageId: "name", data: { name: "LocaleSwitcher" } }],
        },
        {
            code: "",
            filename: filename("resources/js/Components/skip-link.tsx"),
            errors: [{ messageId: "name", data: { name: "Components" } }],
        },
        {
            code: "",
            filename: filename("resources/js/lib/index.ts"),
            errors: [{ messageId: "barrel" }],
        },
    ],
});

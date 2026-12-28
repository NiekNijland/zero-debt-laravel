import { ESLint, Linter } from "eslint";
import { describe, expect, it } from "vitest";

import config from "../../eslint.config.js";

const findings = async (code, file) => {
    const { rules } = await new ESLint({
        overrideConfigFile: true,
        overrideConfig: config,
    }).calculateConfigForFile(file);
    const chosen = {
        "no-restricted-imports": rules["no-restricted-imports"],
        "no-restricted-syntax": rules["no-restricted-syntax"],
    };

    return new Linter()
        .verify(code, { rules: chosen, languageOptions: { sourceType: "module" } })
        .map(({ message }) => message);
};

describe("a bare lazy()", { timeout: 30_000 }, () => {
    it.each([
        ["the import", 'import { lazy } from "react";'],
        ["the renamed import", 'import { lazy as load } from "react";'],
    ])("is refused by %s", async (_spelling, code) => {
        const messages = await findings(code, "resources/js/components/example.tsx");

        expect(messages).toHaveLength(1);
        expect(messages[0]).toContain("lazyWithReload");
    });

    it("is refused through the namespace", async () => {
        const messages = await findings("React.lazy(load);", "resources/js/components/example.tsx");

        expect(messages).toHaveLength(1);
    });

    it("is allowed in the helper, and other names of react are allowed everywhere", async () => {
        await expect(
            findings('import { lazy } from "react";', "resources/js/lib/lazy-with-reload.ts")
        ).resolves.toEqual([]);
        await expect(
            findings('import { Suspense } from "react";', "resources/js/components/example.tsx")
        ).resolves.toEqual([]);
    });
});

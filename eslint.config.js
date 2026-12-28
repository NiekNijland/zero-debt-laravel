import js from "@eslint/js";
import eslintConfigPrettier from "eslint-config-prettier";
import jsxA11y from "eslint-plugin-jsx-a11y";
import react from "eslint-plugin-react";
import reactHooks from "eslint-plugin-react-hooks";
import { defineConfig } from "eslint/config";
import globals from "globals";
import tseslint from "typescript-eslint";

import kebabCase from "./tools/eslint/kebab-case.js";

const settledCoreRules = {
    "no-console": "error",
    "no-empty": "error",
    "no-var": "error",
    "prefer-const": "error",
    eqeqeq: "error",
    curly: "error",
    "one-var": ["error", "never"],
    "no-param-reassign": "error",
    "max-lines": ["error", { max: 400, skipBlankLines: false, skipComments: false }],
};

const settledTypedRules = {
    "@typescript-eslint/no-explicit-any": "error",
    "@typescript-eslint/no-non-null-assertion": "error",
    "@typescript-eslint/no-unnecessary-condition": "error",
    "@typescript-eslint/switch-exhaustiveness-check": "error",
    "@typescript-eslint/prefer-nullish-coalescing": "error",
    "@typescript-eslint/consistent-type-definitions": ["error", "type"],
    "@typescript-eslint/consistent-type-assertions": ["error", { assertionStyle: "never" }],
    "@typescript-eslint/consistent-type-imports": "error",
    "@typescript-eslint/ban-ts-comment": "error",
    "@typescript-eslint/no-floating-promises": "error",
    "@typescript-eslint/require-await": "error",
    "@typescript-eslint/no-misused-spread": "error",
};

const settledReactRules = {
    "react/jsx-curly-brace-presence": ["error", "never"],
    "react/jsx-max-depth": ["error", { max: 8 }],
    "react/function-component-definition": [
        "error",
        { namedComponents: "arrow-function", unnamedComponents: "arrow-function" },
    ],
    "react-hooks/rules-of-hooks": "error",
    "react-hooks/exhaustive-deps": "error",
    "react-hooks/refs": "error",
    "react-hooks/set-state-in-effect": "error",
};

const functionComponentTypes = Object.fromEntries(
    ["FC", "React.FC", "FunctionComponent", "React.FunctionComponent"].map((name) => [
        name,
        {
            message:
                "Type the props on the function (const X = ({ a }: XProps) => ...), not with FC.",
        },
    ])
);

const sourceShapeRules = [
    {
        selector: "TSEnumDeclaration",
        message:
            "An enum comes from the backend through types/generated.ts; a set of values the frontend owns is an as const object with a union type.",
    },
    {
        selector: "Identifier[name='forwardRef']",
        message: "ref is a prop in React 19: never forwardRef.",
    },
    {
        selector:
            ":matches(MemberExpression[object.name='React'], TSQualifiedName[left.name='React'])",
        message: "Import what you use from react by name.",
    },
    {
        selector: "FunctionDeclaration",
        message: "A function is a const arrow: const x = (...) => ...",
    },
    {
        selector: "CallExpression[callee.name='t'][arguments.0.type!='Literal']",
        message:
            "A translation key is a string literal, so the translation key test finds it and a key nothing reads is found too.",
    },
    {
        selector: "ArrowFunctionExpression > Identifier.params[name='props']",
        message: "Destructure the props in the parameters: ({ a, b }: XProps) => ...",
    },
    {
        selector: "CallExpression[callee.name='usePage'][typeArguments]",
        message: "Shared props are typed once in types/index.d.ts; usePage takes no type argument.",
    },
];

const doors = {
    storage: ["localStorage", "sessionStorage"],
    network: ["fetch", "XMLHttpRequest"],
    media: ["matchMedia"],
};

const restrictedGlobals = Object.values(doors)
    .flat()
    .map((name) => ({
        name,
        message: `${name} has one door in lib/: a browser API behaves the same everywhere through it.`,
    }));

const restrictedProperties = ["window", "globalThis"].flatMap((object) =>
    Object.values(doors)
        .flat()
        .map((property) => ({
            object,
            property,
            message: `${property} has one door in lib/: a browser API behaves the same everywhere through it.`,
        }))
);

const reactDefaultImport = {
    name: "react",
    importNames: ["default"],
    message: "Import what you use from react by name.",
};

const bareLazyImport = {
    name: "react",
    importNames: ["lazy"],
    message:
        "Use lazyWithReload from lib/lazy-with-reload: a bare lazy() stays broken after a release removed the chunk.",
};

const focusedTestRules = [
    {
        selector:
            "MemberExpression[property.name=/^(only|skip|todo|skipIf|runIf|fails)$/]:has(> Identifier.object[name=/^(it|test|describe|bench)$/])",
        message: "Every test runs and passes, or is deleted.",
    },
    {
        selector:
            "MemberExpression[property.name=/^(only|skip|todo|skipIf|runIf|fails)$/] > MemberExpression.object > Identifier.object[name=/^(it|test|describe|bench)$/]",
        message: "Every test runs and passes, or is deleted.",
    },
    {
        selector: "CallExpression[callee.name=/^(fit|xit|xtest|fdescribe|xdescribe)$/]",
        message: "Every test runs and passes, or is deleted.",
    },
    {
        selector:
            "CallExpression[callee.property.name=/^(toMatchSnapshot|toMatchInlineSnapshot|toMatchFileSnapshot|toThrowErrorMatchingSnapshot)$/]",
        message: "A test asserts behavior a user meets, never a snapshot.",
    },
];

export default defineConfig(
    {
        linterOptions: { reportUnusedDisableDirectives: "error" },
    },
    js.configs.recommended,
    {
        files: [
            "resources/js/**/*.{ts,tsx}",
            "vite.config.ts",
            "vitest.config.ts",
            "vitest.setup.ts",
        ],
        extends: [tseslint.configs.recommendedTypeChecked, tseslint.configs.stylisticTypeChecked],
        languageOptions: {
            globals: { ...globals.browser },
            parserOptions: { projectService: true, tsconfigRootDir: import.meta.dirname },
        },
        plugins: { names: { rules: { "kebab-case": kebabCase } } },
        rules: {
            ...settledCoreRules,
            ...settledTypedRules,
            "names/kebab-case": ["error"],
            "no-restricted-globals": ["error", ...restrictedGlobals],
            "no-restricted-properties": ["error", ...restrictedProperties],
            "no-restricted-syntax": ["error", ...sourceShapeRules],
            "@typescript-eslint/no-restricted-types": ["error", { types: functionComponentTypes }],
            "no-restricted-imports": ["error", { paths: [reactDefaultImport, bareLazyImport] }],
        },
    },
    {
        files: ["resources/js/**/*.tsx"],
        extends: [
            react.configs.flat.recommended,
            react.configs.flat["jsx-runtime"],
            reactHooks.configs.flat["recommended-latest"],
            jsxA11y.flatConfigs.strict,
        ],
        settings: { react: { version: "detect" } },
        rules: { ...settledReactRules },
    },
    {
        files: ["resources/js/**/*.test.{ts,tsx}", "vitest.setup.ts"],
        rules: {
            "no-restricted-globals": [
                "error",
                ...restrictedGlobals.filter(({ name }) => name === "fetch"),
            ],
            "no-restricted-syntax": ["error", ...sourceShapeRules, ...focusedTestRules],
        },
    },
    {
        files: ["resources/js/lib/**/*.{ts,tsx}"],
        rules: {
            "no-restricted-globals": ["error", "event"],
            "no-restricted-properties": ["error", { object: "window", property: "event" }],
        },
    },
    {
        files: ["resources/js/lib/lazy-with-reload.ts"],
        rules: { "no-restricted-imports": ["error", { paths: [reactDefaultImport] }] },
    },
    {
        files: ["resources/js/types/generated.ts"],
        rules: {
            "no-restricted-syntax": [
                "error",
                ...sourceShapeRules.filter(({ selector }) => selector !== "TSEnumDeclaration"),
            ],
        },
    },
    {
        files: ["resources/js/types/*.d.ts"],
        rules: { "@typescript-eslint/consistent-type-definitions": ["error", "interface"] },
    },
    {
        files: ["vite.config.ts", "vitest.config.ts", "eslint.config.js", "tools/**/*.js"],
        languageOptions: { globals: { ...globals.node } },
    },
    eslintConfigPrettier
);

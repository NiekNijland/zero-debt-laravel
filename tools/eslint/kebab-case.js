import path from "node:path";

const KEBAB = /^[a-z0-9]+(-[a-z0-9]+)*(\.(test|d))?$/;
const EXEMPT_FILES = new Set(["generated.ts", "index.d.ts"]);

export default {
    meta: {
        type: "problem",
        schema: [],
        messages: {
            name: "File and folder names are kebab-case: {{name}} is not.",
            barrel: "No index.ts barrel: import the module that defines the name.",
        },
    },
    create(context) {
        return {
            Program(node) {
                const file = path.relative(context.cwd, context.filename);
                const base = path.basename(file);

                if (EXEMPT_FILES.has(base)) {
                    return;
                }

                if (/^index\.tsx?$/.test(base)) {
                    context.report({ node, messageId: "barrel" });
                    return;
                }

                const segments = file.split(path.sep).slice(2);
                const names = segments.map((segment, position) =>
                    position === segments.length - 1 ? segment.replace(/\.(ts|tsx)$/, "") : segment
                );

                for (const name of names) {
                    if (!KEBAB.test(name)) {
                        context.report({ node, messageId: "name", data: { name } });
                        return;
                    }
                }
            },
        };
    },
};

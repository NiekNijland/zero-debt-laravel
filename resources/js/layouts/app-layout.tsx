import type { ReactNode } from "react";

import { SkipLink } from "@/components/skip-link";
import { useDocumentLanguage } from "@/hooks/use-document-language";

type AppLayoutProps = { children: ReactNode };

export const AppLayout = ({ children }: AppLayoutProps) => {
    useDocumentLanguage();

    return (
        <>
            <SkipLink />
            <main id="content" tabIndex={-1}>
                {children}
            </main>
        </>
    );
};

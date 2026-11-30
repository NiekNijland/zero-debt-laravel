import type { ReactNode } from "react";

import { SkipLink } from "@/components/skip-link";

type AppLayoutProps = { children: ReactNode };

export const AppLayout = ({ children }: AppLayoutProps) => (
    <>
        <SkipLink />
        <main id="content">{children}</main>
    </>
);

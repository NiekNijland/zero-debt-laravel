import { Head } from "@inertiajs/react";
import type { ReactNode } from "react";

import { LocaleSwitcher } from "@/components/locale-switcher";
import { Heading } from "@/components/ui/heading";
import { AppLayout } from "@/layouts/app-layout";
import type { PageData } from "@/types/generated";

type ShowProps = PageData;

const Show = ({ title, locale, urls }: ShowProps) => (
    <>
        <Head title={title} />
        <LocaleSwitcher current={locale} urls={urls} />
        <Heading>{title}</Heading>
    </>
);

Show.layout = (page: ReactNode) => <AppLayout>{page}</AppLayout>;

export default Show;

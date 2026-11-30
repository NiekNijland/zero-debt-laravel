import { Link } from "@inertiajs/react";

import { useTranslate } from "@/hooks/use-translate";
import { Locale } from "@/types/generated";

type LocaleSwitcherProps = { current: Locale; urls: Record<string, string> };

export const LocaleSwitcher = ({ current, urls }: LocaleSwitcherProps) => {
    const t = useTranslate();
    const names: Record<Locale, string> = {
        [Locale.EN]: t("ui.locale.en"),
        [Locale.NL]: t("ui.locale.nl"),
    };

    return (
        <nav aria-label={t("ui.language")}>
            <ul>
                {Object.values(Locale).map((locale) => (
                    <li key={locale}>
                        <Link
                            href={urls[locale] ?? "/"}
                            lang={locale}
                            hrefLang={locale}
                            aria-current={locale === current ? "page" : undefined}
                        >
                            {names[locale]}
                        </Link>
                    </li>
                ))}
            </ul>
        </nav>
    );
};

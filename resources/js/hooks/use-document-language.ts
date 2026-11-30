import { usePage } from "@inertiajs/react";
import { useEffect } from "react";

export const useDocumentLanguage = (): void => {
    const { locale } = usePage().props;

    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);
};

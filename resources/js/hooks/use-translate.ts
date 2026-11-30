import { usePage } from "@inertiajs/react";

import { translate } from "@/lib/translate";

export const useTranslate = (): ((key: string) => string) => {
    const { translations } = usePage().props;

    return (key) => translate(translations, key);
};

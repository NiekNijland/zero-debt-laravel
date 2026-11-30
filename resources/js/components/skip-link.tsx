import { useTranslate } from "@/hooks/use-translate";

export const SkipLink = () => {
    const t = useTranslate();

    return (
        <a className="skip-link" href="#content">
            {t("ui.skip_to_content")}
        </a>
    );
};

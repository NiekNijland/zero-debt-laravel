export type Translations = Readonly<Record<string, string>>;

export const translate = (translations: Translations, key: string): string =>
    translations[key] ?? key;

export const LANGUAGES = ['fr', 'en-GB'] as const;
export type Language = (typeof LANGUAGES)[number];

export const DEFAULT_LANGUAGE: Language = 'fr';

// Shared with the script of index.html that sets the first language.
export const LANGUAGE_STORAGE_KEY = 'menuchef.language';

export function isLanguage(value: string | null | undefined): value is Language {
  return LANGUAGES.some((language) => language === value);
}

// The first browser language the app speaks, by its primary subtag, else the default one.
export function fromBrowser(preferred: readonly string[]): Language {
  for (const tag of preferred) {
    const primary = tag.toLowerCase().split('-')[0];
    const match = LANGUAGES.find((language) => language.toLowerCase().split('-')[0] === primary);
    if (match !== undefined) {
      return match;
    }
  }

  return DEFAULT_LANGUAGE;
}

// "English", not "British English": the region only shows when two variants of a language ship.
export function nativeName(code: string, all: readonly string[] = LANGUAGES): string {
  const primary = primaryOf(code);
  const shared = all.filter((other) => primaryOf(other) === primary).length > 1;
  const name =
    new Intl.DisplayNames([code], { type: 'language' }).of(shared ? code : primary) ?? code;

  return name.charAt(0).toLocaleUpperCase(code) + name.slice(1);
}

function primaryOf(code: string): string {
  return code.toLowerCase().split('-')[0];
}

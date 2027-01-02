import { provideEnvironmentInitializer } from '@angular/core';
import { TranslocoTestingModule } from '@jsverse/transloco';
import { provideTranslocoMessageformat } from '@jsverse/transloco-messageformat';
import en from '../../public/i18n/fr.json';
import { DEFAULT_LANGUAGE, LANGUAGE_STORAGE_KEY } from '../app/core/i18n/languages';

// The real default-language file, loaded at once, so tests read the text a user sees.
// Keys are computed: written as literals, "fr" and "en-GB" would need different quoting for Prettier.
export function translocoTesting(langs: Record<string, object> = { [DEFAULT_LANGUAGE]: en }) {
  const languages = Object.keys(langs);

  return [
    TranslocoTestingModule.forRoot({
      langs,
      translocoConfig: {
        availableLangs: languages,
        defaultLang: languages[0],
        reRenderOnLangChange: true,
      },
      preloadLangs: true,
    }),
  ];
}

export const translocoTestingProviders = [
  provideTranslocoMessageformat(),
  // The test browser speaks English, whatever the default language of the app.
  provideEnvironmentInitializer(() => localStorage.setItem(LANGUAGE_STORAGE_KEY, DEFAULT_LANGUAGE)),
];

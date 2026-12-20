import { inject } from '@angular/core';
import { CanMatchFn, RedirectFunction, Router } from '@angular/router';
import { LanguageService } from './language.service';
import { isLanguage } from './languages';

export const knownLanguage: CanMatchFn = (_route, segments) => {
  const language = segments[0]?.path;

  return isLanguage(language) ? inject(LanguageService).activate(language) : false;
};

// Any path without a language gets the preferred one in front of it, query and fragment kept.
export const withPreferredLanguage: RedirectFunction = ({ url, queryParams, fragment }) => {
  const language = inject(LanguageService).preferred();

  return inject(Router).createUrlTree(['/', language, ...url.map((segment) => segment.path)], {
    queryParams,
    fragment: fragment ?? undefined,
  });
};

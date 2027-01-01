import { DOCUMENT, Injectable, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { TranslocoService } from '@jsverse/transloco';
import { Observable, map } from 'rxjs';
import { LANGUAGE_STORAGE_KEY, Language, fromBrowser, isLanguage } from './languages';

@Injectable({ providedIn: 'root' })
export class LanguageService {
  private readonly document = inject(DOCUMENT);
  private readonly router = inject(Router);
  private readonly transloco = inject(TranslocoService);

  readonly language = signal<Language>(this.preferred());

  // The language of the URL wins: it is loaded before the route opens, so no key ever shows.
  activate(language: Language): Observable<true> {
    return this.transloco.load(language).pipe(
      map(() => {
        this.transloco.setActiveLang(language);
        this.document.documentElement.lang = language;
        localStorage.setItem(LANGUAGE_STORAGE_KEY, language);
        this.language.set(language);

        return true as const;
      }),
    );
  }

  // Same page under the other prefix: the router keeps the components, so nothing reloads.
  switchTo(language: Language): Promise<boolean> {
    return this.router.navigateByUrl(this.under(this.router.url, language));
  }

  /** The same address under the prefix of another language, unchanged for one the app does not speak. */
  under(url: string, language: string | null | undefined): string {
    if (!isLanguage(language)) {
      return url;
    }
    const tree = this.router.parseUrl(url);
    const segments = tree.root.children['primary']?.segments.map((segment) => segment.path) ?? [];
    const rest = isLanguage(segments[0]) ? segments.slice(1) : segments;

    return this.router.serializeUrl(
      this.router.createUrlTree(['/', language, ...rest], {
        queryParams: tree.queryParams,
        fragment: tree.fragment ?? undefined,
      }),
    );
  }

  preferred(): Language {
    const stored = localStorage.getItem(LANGUAGE_STORAGE_KEY);

    return isLanguage(stored) ? stored : fromBrowser(navigator.languages);
  }
}

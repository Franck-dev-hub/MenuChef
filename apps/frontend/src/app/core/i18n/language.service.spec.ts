import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';
import { TranslocoService } from '@jsverse/transloco';
import { translocoTesting } from '../../../testing/transloco-testing';
import { knownLanguage, withPreferredLanguage } from './language.guard';
import { LanguageService } from './language.service';
import { LANGUAGES, LANGUAGE_STORAGE_KEY } from './languages';

@Component({ template: '' })
class Blank {}

describe('LanguageService', () => {
  const [first] = LANGUAGES;
  const other = LANGUAGES.at(-1) ?? first;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      imports: translocoTesting(Object.fromEntries(LANGUAGES.map((language) => [language, {}]))),
      providers: [
        provideRouter([
          {
            path: ':lang',
            canMatch: [knownLanguage],
            children: [{ path: '**', component: Blank }],
          },
          { path: '**', redirectTo: withPreferredLanguage },
        ]),
      ],
    });
  });

  it('opens a path without a language under the preferred one', async () => {
    localStorage.setItem(LANGUAGE_STORAGE_KEY, other);
    const router = TestBed.inject(Router);

    await router.navigateByUrl('/items/12?tab=steps');

    expect(router.url).toBe(`/${other}/items/12?tab=steps`);
  });

  it('activates the language of the URL and remembers it', async () => {
    await TestBed.inject(Router).navigateByUrl(`/${other}/`);

    expect(TestBed.inject(TranslocoService).getActiveLang()).toBe(other);
    expect(document.documentElement.lang).toBe(other);
    expect(localStorage.getItem(LANGUAGE_STORAGE_KEY)).toBe(other);
  });

  it('puts an address under the prefix of a language the app speaks only', () => {
    const languages = TestBed.inject(LanguageService);
    const address = (url: string, language: string | null): string =>
      languages.under(url, language);

    expect(address(`/${first}/items/12?tab=steps#top`, other)).toBe(
      `/${other}/items/12?tab=steps#top`,
    );
    expect(address('/items', other)).toBe(`/${other}/items`);
    expect(address(`/${first}/items`, 'xx-XX')).toBe(`/${first}/items`);
    expect(address(`/${first}/items`, null)).toBe(`/${first}/items`);
  });

  it('switches language on the same page, keeping the query', async () => {
    const router = TestBed.inject(Router);
    await router.navigateByUrl(`/${first}/items/12?tab=steps`);

    await TestBed.inject(LanguageService).switchTo(other);

    expect(router.url).toBe(`/${other}/items/12?tab=steps`);
    expect(TestBed.inject(LanguageService).language()).toBe(other);
  });
});

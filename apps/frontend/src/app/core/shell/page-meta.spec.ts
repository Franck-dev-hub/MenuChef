import { DOCUMENT } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Meta, Title } from '@angular/platform-browser';
import { TranslocoService } from '@jsverse/transloco';
import { of } from 'rxjs';
import { LANGUAGES } from '../i18n/languages';
import { PageMeta } from './page-meta';

describe('PageMeta', () => {
  function visit(path: string, heading: string | null) {
    TestBed.configureTestingModule({
      providers: [{ provide: TranslocoService, useValue: { selectTranslate: () => of('Lead') } }],
    });
    TestBed.inject(Title).setTitle('Self All');
    const document = TestBed.inject(DOCUMENT);
    history.replaceState(null, '', path);
    document.body.innerHTML =
      heading === null ? '<main></main>' : `<main><h1>${heading}</h1></main>`;
    const page = TestBed.inject(PageMeta);
    page.watch();
    page.update();

    return document;
  }

  afterEach(() => history.replaceState(null, '', '/'));

  it("puts the page's heading before the app's name", () => {
    expect(visit('/fr/login', 'Connexion').title).toBe('Connexion - Self All');
  });

  it("keeps the app's name alone on the landing and without a heading", () => {
    expect(visit('/fr', 'Tout ce qui compte').title).toBe('Self All');
    TestBed.resetTestingModule();
    expect(visit('/fr/page-2', null).title).toBe('Self All');
  });

  it("takes the page's own title when its h1 is only the app's name", () => {
    const document = visit('/fr/about', 'Self All');
    document.querySelector('h1')?.setAttribute('data-page-title', 'À propos');
    TestBed.inject(PageMeta).update();

    expect(document.title).toBe('À propos - Self All');
  });

  it('gives a public page its address and languages, and describes it', () => {
    const document = visit('/fr/legal/privacy', 'Confidentialité');

    expect(document.querySelector('link[rel="canonical"]')?.getAttribute('href')).toBe(
      `${location.origin}/fr/legal/privacy`,
    );
    expect(document.querySelectorAll('link[hreflang]').length).toBe(LANGUAGES.length + 1);
    expect(TestBed.inject(Meta).getTag('name="description"')?.content).toBe('Lead');
    expect(TestBed.inject(Meta).getTag('name="robots"')).toBeNull();
  });

  it('asks search engines to skip a page behind the login', () => {
    const document = visit('/fr/settings', 'Réglages');

    expect(TestBed.inject(Meta).getTag('name="robots"')?.content).toBe('noindex');
    expect(document.querySelector('link[rel="canonical"]')).toBeNull();
  });
});

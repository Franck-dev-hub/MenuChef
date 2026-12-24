import { EnvironmentInjector, runInInjectionContext } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Router, UrlTree, provideRouter } from '@angular/router';
import { APP_PAGES } from '../../app.pages';
import { AuthService } from '../auth/auth.service';
import { LanguageService } from '../i18n/language.service';
import { NativeSession } from '../platform/native-session';
import { signedOut, visitor } from './account.guards';

describe('visitor', () => {
  const open = async (signedIn: boolean, native: boolean): Promise<string | boolean> => {
    TestBed.configureTestingModule({
      providers: [
        provideRouter([]),
        { provide: AuthService, useValue: { load: () => Promise.resolve(signedIn) } },
        { provide: LanguageService, useValue: { language: () => 'fr' } },
        { provide: NativeSession, useValue: { native } },
      ],
    });
    const result = await runInInjectionContext(TestBed.inject(EnvironmentInjector), () =>
      visitor({}, [], {} as Parameters<typeof visitor>[2]),
    );

    return result instanceof UrlTree
      ? TestBed.inject(Router).serializeUrl(result)
      : (result as boolean);
  };

  it('shows the landing to a visitor of the web', async () => {
    expect(await open(false, false)).toBe(true);
  });

  it('sends someone signed in to the app', async () => {
    expect(await open(true, false)).toBe(`/fr/${APP_PAGES[0].path}`);
  });

  it('opens an installed app on the login page', async () => {
    expect(await open(false, true)).toBe('/fr/login');
  });

  it('opens an installed app on the app once signed in', async () => {
    expect(await open(true, true)).toBe(`/fr/${APP_PAGES[0].path}`);
  });
});

describe('signedOut', () => {
  const open = async (signedIn: boolean): Promise<string | boolean> => {
    TestBed.configureTestingModule({
      providers: [
        provideRouter([]),
        { provide: AuthService, useValue: { load: () => Promise.resolve(signedIn) } },
        { provide: LanguageService, useValue: { language: () => 'fr' } },
      ],
    });
    const result = await runInInjectionContext(TestBed.inject(EnvironmentInjector), () =>
      signedOut({}, [], {} as Parameters<typeof signedOut>[2]),
    );

    return result instanceof UrlTree
      ? TestBed.inject(Router).serializeUrl(result)
      : (result as boolean);
  };

  it('shows the login page to someone signed out', async () => {
    expect(await open(false)).toBe(true);
  });

  it('sends someone signed in to the app instead', async () => {
    expect(await open(true)).toBe(`/fr/${APP_PAGES[0].path}`);
  });
});

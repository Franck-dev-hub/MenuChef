import { inject } from '@angular/core';
import { CanMatchFn, Router } from '@angular/router';
import { APP_PAGES } from '../../app.pages';
import { LanguageService } from '../i18n/language.service';
import { AuthService } from '../auth/auth.service';
import { NativeSession } from '../platform/native-session';

// Written by the auth option: replaces the core file that lets everyone in.
// Every inject() comes before the await: Angular forbids it once the guard has yielded.

/** The app itself: a visitor without a session goes to the login page, then comes back. */
export const signedIn: CanMatchFn = async () => {
  const router = inject(Router);
  const language = inject(LanguageService).language();
  if (await inject(AuthService).load()) {
    return true;
  }
  const back = router.currentNavigation()?.extractedUrl.toString() ?? router.url;

  return router.createUrlTree(['/', language, 'login'], { queryParams: { back } });
};

/** The landing page: someone signed in came back for the app, so they skip it. */
export const visitor: CanMatchFn = async () => {
  const router = inject(Router);
  const language = inject(LanguageService).language();
  const native = inject(NativeSession).native;
  if (await inject(AuthService).load()) {
    return router.createUrlTree(['/', language, APP_PAGES[0].path]);
  }

  // An installed app was already chosen: its landing would sell it again.
  return native ? router.createUrlTree(['/', language, 'login']) : true;
};

/** Login and sign-up: someone signed in who reaches them, by history or an old tab, goes to the app. */
export const signedOut: CanMatchFn = async () => {
  const router = inject(Router);
  const language = inject(LanguageService).language();

  return (await inject(AuthService).load())
    ? router.createUrlTree(['/', language, APP_PAGES[0].path])
    : true;
};

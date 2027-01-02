import { Routes } from '@angular/router';
import { signedOut } from './core/account/account.guards';

const ROUTES: Routes = [
  {
    path: 'login',
    canMatch: [signedOut],
    loadComponent: () => import('./features/auth/login/login-page').then((page) => page.LoginPage),
  },
  {
    path: 'register',
    canMatch: [signedOut],
    loadComponent: () =>
      import('./features/auth/register/register-page').then((page) => page.RegisterPage),
  },
  {
    path: 'forgot-password',
    loadComponent: () =>
      import('./features/auth/forgot-password/forgot-password-page').then(
        (page) => page.ForgotPasswordPage,
      ),
  },
  {
    path: 'reset-password',
    loadComponent: () =>
      import('./features/auth/reset-password/reset-password-page').then(
        (page) => page.ResetPasswordPage,
      ),
  },
  {
    path: 'verify-email',
    loadComponent: () =>
      import('./features/auth/verify-email/verify-email-page').then((page) => page.VerifyEmailPage),
  },
  {
    path: 'external-login',
    loadComponent: () =>
      import('./features/auth/external-login/external-login-page').then(
        (page) => page.ExternalLoginPage,
      ),
  },
  {
    path: 'link-login',
    loadComponent: () =>
      import('./features/auth/link-login/link-login-page').then((page) => page.LinkLoginPage),
  },
  {
    path: 'confirm-email',
    loadComponent: () =>
      import('./features/auth/confirm-email/confirm-email-page').then(
        (page) => page.ConfirmEmailPage,
      ),
  },
];

// Written by the auth option: replaces the empty core file.
// Bare: the header and the tint of these pages reach the edges of the window.
export const OPTION_ROUTES: Routes = ROUTES.map((route) => ({ ...route, data: { bare: true } }));

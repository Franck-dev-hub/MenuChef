import { Routes } from '@angular/router';
import { signedOut } from './core/account/account.guards';

// Written by the auth option: replaces the empty core file.
export const OPTION_ROUTES: Routes = [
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
    path: 'confirm-email',
    loadComponent: () =>
      import('./features/auth/confirm-email/confirm-email-page').then(
        (page) => page.ConfirmEmailPage,
      ),
  },
];

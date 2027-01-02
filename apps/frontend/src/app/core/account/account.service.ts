import { Injectable, computed, inject } from '@angular/core';
import { accountSettings } from '../../account.settings';
import { AuthService } from '../auth/auth.service';
import { ExternalLoginService } from '../auth/external-login.service';
import { NativeSession } from '../platform/native-session';
import { AvatarHue } from './avatar-hues';

export interface Account {
  readonly name: string;
  readonly email: string;
  /** The avatar's colour, null for the accent. */
  readonly hue?: AvatarHue | null;
}

// Written by the auth option: replaces the core file that has no account.
@Injectable({ providedIn: 'root' })
export class AccountService {
  private readonly auth = inject(AuthService);

  readonly account = computed<Account | null>(() => {
    const user = this.auth.user();

    return user ? { name: user.username, email: user.email, hue: user.hue ?? null } : null;
  });
  readonly signInPath: string | null = 'login';
  readonly signUpPath: string | null = 'register';
  readonly settingsSection = accountSettings;
  /** The app's menus show once signed in: a visitor only sees the landing and the auth pages. */
  readonly admitted = computed(() => this.auth.loggedIn());

  constructor() {
    void this.auth.load();
    if (inject(NativeSession).native) {
      inject(ExternalLoginService).listen();
    }
  }

  signOut(): Promise<void> {
    return this.auth.logout();
  }

  // Nothing said when it fails: the screen already speaks the new language.
  async saveLanguage(language: string): Promise<void> {
    if (this.auth.loggedIn()) {
      await this.auth.changeLanguage(language);
    }
  }
}

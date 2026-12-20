import { Injectable, computed, inject } from '@angular/core';
import { AuthService } from '../auth/auth.service';

export interface Account {
  readonly name: string;
  readonly email: string;
}

// Written by the auth option: replaces the core file that has no account.
@Injectable({ providedIn: 'root' })
export class AccountService {
  private readonly auth = inject(AuthService);

  readonly account = computed<Account | null>(() => {
    const user = this.auth.user();

    return user ? { name: user.username, email: user.email } : null;
  });
  readonly signInPath: string | null = 'login';
  readonly signUpPath: string | null = 'register';
  /** The app's menus show once signed in: a visitor only sees the landing and the auth pages. */
  readonly admitted = computed(() => this.auth.loggedIn());

  constructor() {
    void this.auth.load();
  }

  signOut(): Promise<void> {
    return this.auth.logout();
  }
}

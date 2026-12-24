import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { AvatarHue } from '../account/avatar-hues';
import { NativeSession } from '../platform/native-session';
import { Outcome, refusal } from './outcome';

export interface CurrentUser {
  readonly email: string;
  readonly username: string;
  /** Null keeps the accent. Missing from a native build's account saved before it existed. */
  readonly hue?: AvatarHue | null;
  readonly roles: readonly string[];
}

// The codes the login can answer: code_required asks for the 2FA code, then the same login again.
const LOGIN_FAILURES = [
  'invalid_credentials',
  'too_many_attempts',
  'account_suspended',
  'account_paused',
  'account_deleting',
  'code_required',
  'invalid_code',
] as const;

export type LoginFailure = (typeof LOGIN_FAILURES)[number] | 'unknown';

export interface Registration {
  readonly username: string;
  readonly email: string;
  readonly password: string;
}

/** The API's code for each field it refused, such as { email: 'taken' }. */
export interface EmailLink {
  current: string;
  email: string;
  expires: number;
  hash: string;
}
export type { FieldErrors, Outcome } from './outcome';

// The session cookie is HttpOnly: the web app learns who is logged in from /api/auth/me only.
// A native build cannot carry that cookie: it logs in for a bearer token instead.

// A native build keeps the account it last saw, to open offline: the token alone names no one.
const USER_STORAGE_KEY = 'menuchef.user';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly session = inject(NativeSession);
  private readonly current = signal<CurrentUser | null | undefined>(undefined);

  readonly user = this.current.asReadonly();
  readonly loggedIn = computed(() => !!this.current());

  async load(): Promise<CurrentUser | null> {
    const known = this.current();
    if (known !== undefined) {
      return known;
    }
    try {
      this.signIn(await firstValueFrom(this.http.get<CurrentUser>('/api/auth/me')));
    } catch (error) {
      // Status 0: no answer at all. Only the API can end a session, and it was not reached.
      const offline = error instanceof HttpErrorResponse && error.status === 0;
      this.current.set(offline && this.session.bearer() !== null ? this.remembered() : null);
      if (error instanceof HttpErrorResponse && error.status === 401) {
        await this.forget();
      }
    }

    return this.current() ?? null;
  }

  /** login: an email or a username. */
  async login(
    login: string,
    password: string,
    remember = false,
    code?: string,
    resume = false,
  ): Promise<LoginFailure | null> {
    try {
      if (this.session.native) {
        const answer = await firstValueFrom(
          this.http.post<{ token: string; user: CurrentUser }>('/api/auth/token', {
            login,
            password,
            code,
            ...(resume ? { resume } : {}),
          }),
        );
        await this.session.save(answer.token);
        this.signIn(answer.user);

        return null;
      }
      this.current.set(
        await firstValueFrom(
          this.http.post<CurrentUser>('/api/auth/login', {
            login,
            password,
            code,
            ...(resume ? { resume } : {}),
            _remember_me: remember,
          }),
        ),
      );

      return null;
    } catch (error) {
      const answer = error instanceof HttpErrorResponse ? error.error?.error : undefined;

      return LOGIN_FAILURES.find((failure) => failure === answer) ?? 'unknown';
    }
  }

  async register(registration: Registration): Promise<Outcome> {
    try {
      this.current.set(
        await firstValueFrom(this.http.post<CurrentUser>('/api/auth/register', registration)),
      );
      // The account exists, but the session the API opened is a cookie the build never sends.
      if (this.session.native) {
        await this.login(registration.email, registration.password);
      }

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  // Answers the same whether the email has an account or not.
  async forgot(email: string, language: string): Promise<Outcome> {
    try {
      await firstValueFrom(this.http.post('/api/auth/password/forgot', { email, language }));

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  async reset(
    link: { email: string; expires: number; hash: string },
    password: string,
  ): Promise<Outcome> {
    try {
      await firstValueFrom(this.http.post('/api/auth/password/reset', { ...link, password }));

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  /** Signs this session in again: a new password ends every session, this one included. */
  async changePassword(current: string, password: string): Promise<Outcome> {
    try {
      const answer = await firstValueFrom(
        this.http.post<{ token?: string } | null>('/api/auth/account/password', {
          current,
          password,
        }),
      );
      if (answer?.token) {
        await this.session.save(answer.token);
      }

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  /** Null when the name is free, else why not: invalid, taken, same, too_many_attempts or unknown. */
  async checkUsername(username: string): Promise<string | null> {
    try {
      const answer = await firstValueFrom(
        this.http.get<{ error: string | null }>('/api/auth/account/username', {
          params: { username },
        }),
      );

      return answer.error;
    } catch (error) {
      const outcome = refusal(error);

      return outcome.ok ? null : (outcome.error ?? 'unknown');
    }
  }

  async changeUsername(username: string): Promise<Outcome> {
    return this.update('/api/auth/account/username', { username });
  }

  async changeHue(hue: AvatarHue | null): Promise<Outcome> {
    return this.update('/api/auth/account/avatar', { hue });
  }

  /** Mails a link to the new address: the email changes only once it is opened. */
  async changeEmail(change: {
    email: string;
    password: string;
    code: string;
    language: string;
  }): Promise<Outcome> {
    try {
      await firstValueFrom(this.http.post('/api/auth/account/email', change));

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  // The email is the login: the API ends every session, so this one is forgotten too.
  confirmEmail(link: EmailLink): Promise<Outcome> {
    return this.leave('/api/auth/email/confirm', link);
  }

  // The next login asks to take the account back.
  pauseAccount(confirm: { password: string; code: string }): Promise<Outcome> {
    return this.leave('/api/auth/account/pause', confirm);
  }

  deleteAccount(confirm: {
    confirmation: string;
    password: string;
    code: string;
  }): Promise<Outcome> {
    return this.leave('/api/auth/account/delete', confirm);
  }

  async logout(): Promise<void> {
    try {
      await firstValueFrom(this.http.post('/api/auth/logout', null));
    } finally {
      await this.forget();
    }
  }

  // The API ends this session with the others: the app forgets it too.
  private async leave(url: string, body: object): Promise<Outcome> {
    try {
      await firstValueFrom(this.http.post(url, body));
      await this.forget();

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  // The API answers with the account as it now is.
  private async update(url: string, body: object): Promise<Outcome> {
    try {
      this.signIn(await firstValueFrom(this.http.post<CurrentUser>(url, body)));

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  private signIn(user: CurrentUser): void {
    this.current.set(user);
    if (this.session.native) {
      localStorage.setItem(USER_STORAGE_KEY, JSON.stringify(user));
    }
  }

  private remembered(): CurrentUser | null {
    const stored = localStorage.getItem(USER_STORAGE_KEY);

    return stored === null ? null : (JSON.parse(stored) as CurrentUser);
  }

  private async forget(): Promise<void> {
    await this.session.save(null);
    localStorage.removeItem(USER_STORAGE_KEY);
    this.current.set(null);
  }
}

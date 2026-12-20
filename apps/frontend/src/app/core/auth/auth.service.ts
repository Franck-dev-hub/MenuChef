import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { firstValueFrom } from 'rxjs';

export interface CurrentUser {
  readonly email: string;
  readonly username: string;
  readonly roles: readonly string[];
}

export type LoginFailure = 'invalid_credentials' | 'too_many_attempts' | 'unknown';

export interface Registration {
  readonly username: string;
  readonly email: string;
  readonly password: string;
}

/** The API's code for each field it refused, such as { email: 'taken' }. */
export type FieldErrors = Partial<Record<'username' | 'email' | 'password', string>>;

export type Outcome =
  | { readonly ok: true }
  | { readonly ok: false; readonly errors: FieldErrors; readonly error?: string };

// The session cookie is HttpOnly: the web app learns who is logged in from /api/auth/me only.
@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly current = signal<CurrentUser | null | undefined>(undefined);

  readonly user = this.current.asReadonly();
  readonly loggedIn = computed(() => !!this.current());

  async load(): Promise<CurrentUser | null> {
    const known = this.current();
    if (known !== undefined) {
      return known;
    }
    try {
      this.current.set(await firstValueFrom(this.http.get<CurrentUser>('/api/auth/me')));
    } catch {
      this.current.set(null);
    }

    return this.current() ?? null;
  }

  async login(email: string, password: string, remember = false): Promise<LoginFailure | null> {
    try {
      this.current.set(
        await firstValueFrom(
          this.http.post<CurrentUser>('/api/auth/login', {
            email,
            password,
            _remember_me: remember,
          }),
        ),
      );

      return null;
    } catch (error) {
      const code = error instanceof HttpErrorResponse ? error.error?.error : undefined;

      return code === 'invalid_credentials' || code === 'too_many_attempts' ? code : 'unknown';
    }
  }

  async register(registration: Registration): Promise<Outcome> {
    try {
      this.current.set(
        await firstValueFrom(this.http.post<CurrentUser>('/api/auth/register', registration)),
      );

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

  async logout(): Promise<void> {
    await firstValueFrom(this.http.post('/api/auth/logout', null));
    this.current.set(null);
  }
}

function refusal(error: unknown): Outcome {
  const body: unknown = error instanceof HttpErrorResponse ? error.error : null;
  const errors = isRecord(body) && isRecord(body['errors']) ? (body['errors'] as FieldErrors) : {};
  const code = isRecord(body) && typeof body['error'] === 'string' ? body['error'] : undefined;

  return { ok: false, errors, error: code ?? (Object.keys(errors).length ? undefined : 'unknown') };
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null;
}

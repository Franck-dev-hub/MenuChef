import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, firstValueFrom } from 'rxjs';

export interface TwoFactorState {
  readonly on: boolean;
  /** Backup codes not used yet. */
  readonly backupCodes: number;
}

/** What to add to the authenticator app: the QR code, or the secret typed by hand. */
export interface TwoFactorSetup {
  readonly secret: string;
  readonly uri: string;
  readonly qr: string;
}

export type TwoFactorFailure =
  'invalid_code' | 'invalid_password' | 'too_many_attempts' | 'already_on' | 'unknown';

export type Answer<T> =
  | { readonly ok: true; readonly value: T }
  | { readonly ok: false; readonly error: TwoFactorFailure };

const FAILURES: readonly TwoFactorFailure[] = [
  'invalid_code',
  'invalid_password',
  'too_many_attempts',
  'already_on',
];

// The 2FA settings of the account logged in: the login itself asks for the code, see AuthService.
@Injectable({ providedIn: 'root' })
export class TwoFactorService {
  private readonly http = inject(HttpClient);

  state(): Promise<Answer<TwoFactorState>> {
    return this.ask(this.http.get<TwoFactorState>('/api/auth/two-factor'));
  }

  start(): Promise<Answer<TwoFactorSetup>> {
    return this.ask(this.http.post<TwoFactorSetup>('/api/auth/two-factor/start', null));
  }

  /** The first code turns it on, and gets the backup codes, shown this once. */
  confirm(code: string): Promise<Answer<readonly string[]>> {
    return this.codes('/api/auth/two-factor/confirm', { code });
  }

  renewBackupCodes(code: string): Promise<Answer<readonly string[]>> {
    return this.codes('/api/auth/two-factor/backup-codes', { code });
  }

  disable(password: string, code: string): Promise<Answer<null>> {
    return this.ask(this.http.post<null>('/api/auth/two-factor/disable', { password, code }));
  }

  private async codes(url: string, body: object): Promise<Answer<readonly string[]>> {
    const answer = await this.ask(this.http.post<{ backupCodes: string[] }>(url, body));

    return answer.ok ? { ok: true, value: answer.value.backupCodes } : answer;
  }

  private async ask<T>(request: Observable<T>): Promise<Answer<T>> {
    try {
      return { ok: true, value: await firstValueFrom(request) };
    } catch (error) {
      const code: unknown = error instanceof HttpErrorResponse ? error.error?.error : undefined;

      return { ok: false, error: FAILURES.find((failure) => failure === code) ?? 'unknown' };
    }
  }
}

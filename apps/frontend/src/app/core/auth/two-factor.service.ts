import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, firstValueFrom } from 'rxjs';
import { NativeSession } from '../platform/native-session';
import { IdentityProof } from './identity-proof';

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
  | 'invalid_code'
  | 'invalid_password'
  | 'invalid_mail_code'
  | 'too_many_attempts'
  | 'already_on'
  | 'unknown';

export type Answer<T> =
  | { readonly ok: true; readonly value: T }
  | { readonly ok: false; readonly error: TwoFactorFailure };

const FAILURES: readonly TwoFactorFailure[] = [
  'invalid_code',
  'invalid_password',
  'invalid_mail_code',
  'too_many_attempts',
  'already_on',
];

// The 2FA settings of the account logged in: the login itself asks for the code, see AuthService.
@Injectable({ providedIn: 'root' })
export class TwoFactorService {
  private readonly http = inject(HttpClient);
  private readonly session = inject(NativeSession);

  state(): Promise<Answer<TwoFactorState>> {
    return this.ask(this.http.get<TwoFactorState>('/api/auth/two-factor'));
  }

  start(proof: IdentityProof): Promise<Answer<TwoFactorSetup>> {
    return this.ask(this.http.post<TwoFactorSetup>('/api/auth/two-factor/start', proof));
  }

  /** The first code turns it on, and gets the backup codes, shown this once. */
  async confirm(code: string): Promise<Answer<readonly string[]>> {
    const answer = await this.ask(
      this.http.post<{ backupCodes: string[]; token?: string }>('/api/auth/two-factor/confirm', {
        code,
      }),
    );
    if (!answer.ok) {
      return answer;
    }
    // Turning it on ends every session: a native build goes on with a new token.
    if (answer.value.token) {
      await this.session.save(answer.value.token);
    }

    return { ok: true, value: answer.value.backupCodes };
  }

  async renewBackupCodes(code: string): Promise<Answer<readonly string[]>> {
    const answer = await this.ask(
      this.http.post<{ backupCodes: string[] }>('/api/auth/two-factor/backup-codes', { code }),
    );

    return answer.ok ? { ok: true, value: answer.value.backupCodes } : answer;
  }

  async disable(proof: IdentityProof): Promise<Answer<null>> {
    const answer = await this.ask(
      this.http.post<{ token: string } | null>('/api/auth/two-factor/disable', proof),
    );
    if (!answer.ok) {
      return answer;
    }
    // An admin loses the role, which ends every session: a native build gets a new token.
    if (answer.value?.token) {
      await this.session.save(answer.value.token);
    }

    return { ok: true, value: null };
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

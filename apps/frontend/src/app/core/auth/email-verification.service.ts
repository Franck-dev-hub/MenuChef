import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { Outcome, refusal } from './outcome';

export interface VerificationLink {
  readonly email: string;
  readonly expires: number;
  readonly hash: string;
}

export interface PendingAccount {
  readonly username: string;
  readonly verified: boolean;
}

@Injectable({ providedIn: 'root' })
export class EmailVerificationService {
  private readonly http = inject(HttpClient);

  // Answers the account, or the API's error code.
  async check(link: VerificationLink): Promise<PendingAccount | string> {
    try {
      return await firstValueFrom(
        this.http.post<PendingAccount>('/api/auth/email/verify/check', link),
      );
    } catch (error) {
      const outcome = refusal(error);

      return (outcome.ok ? undefined : outcome.error) ?? 'unknown';
    }
  }

  verify(link: VerificationLink): Promise<Outcome> {
    return this.post('/api/auth/email/verify', link);
  }

  // login: an email or a username. The answer never tells whether it has an account.
  resend(login: string, language: string): Promise<Outcome> {
    return this.post('/api/auth/email/resend', { login, language });
  }

  private async post(url: string, body: object): Promise<Outcome> {
    try {
      await firstValueFrom(this.http.post(url, body));

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }
}

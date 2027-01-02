import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { DOCUMENT, Injectable, inject } from '@angular/core';
import { Router } from '@angular/router';
import { TranslocoService } from '@jsverse/transloco';
import { firstValueFrom } from 'rxjs';
import { OPTION_EXTERNAL_PROVIDERS } from '../../external.providers';
import { LanguageService } from '../i18n/language.service';
import { NativeSession } from '../platform/native-session';
import { AuthService } from './auth.service';
import { ExternalProvider, PROJECT_EXTERNAL_PROVIDERS } from './external-provider';
import { IdentityProof } from './identity-proof';
import { Outcome, refusal } from './outcome';

export interface ExternalAccount {
  readonly provider: string;
  readonly label: string;
  /** The outside account linked, null for none. */
  readonly account: string | null;
}

/** What to remember while the user is at the provider. */
export interface ExternalTrip {
  readonly intent: 'login' | 'link';
  readonly back?: string;
  /** Native builds only: proves the code comes back to the app that asked for it. */
  readonly verifier?: string;
}

export interface ExternalRefusal {
  readonly error: string;
  /** With link_needed: the address of the account already here. */
  readonly email?: string;
}

const TRIP_STORAGE_KEY = 'menuchef.external';

@Injectable({ providedIn: 'root' })
export class ExternalLoginService {
  private readonly http = inject(HttpClient);
  private readonly auth = inject(AuthService);
  private readonly session = inject(NativeSession);
  private readonly language = inject(LanguageService).language;
  private readonly transloco = inject(TranslocoService);
  private readonly router = inject(Router);
  private readonly document = inject(DOCUMENT);
  private readonly known = [
    ...OPTION_EXTERNAL_PROVIDERS,
    ...(inject(PROJECT_EXTERNAL_PROVIDERS, { optional: true }) ?? []),
  ];
  private readonly shell = this.document.defaultView?.nativeShell?.externalLogin;

  /** False without any provider, and in an app installed before it knew how to come back. */
  readonly possible = this.known.length > 0 && (!this.session.native || this.shell !== undefined);

  /** Those whose keys are set on the server. Asks nothing when the app knows none. */
  async offered(): Promise<readonly ExternalProvider[]> {
    if (!this.possible) {
      return [];
    }
    try {
      const on = await firstValueFrom(this.http.get<string[]>('/api/auth/external'));

      return this.known.filter((provider) => on.includes(provider.name));
    } catch {
      return [];
    }
  }

  /** Brings a native build back to the page that ends the login. */
  listen(): void {
    this.shell?.onReturn((url) => {
      // Android gives the address again when it reopens an app it had closed: that login is over.
      if (localStorage.getItem(TRIP_STORAGE_KEY) === null) {
        return;
      }
      const query = new URL(url).searchParams;
      void this.router.navigate(['/', this.language(), 'external-login'], {
        queryParams: { code: query.get('code'), error: query.get('error') },
      });
    });
  }

  /** Leaves for the provider: only a refusal comes back here. */
  login(provider: string, remember: boolean, back?: string): Promise<Outcome> {
    return this.leave(`/api/auth/external/${provider}/start`, { remember }, 'login', back);
  }

  link(provider: string, proof: IdentityProof): Promise<Outcome> {
    return this.leave(`/api/auth/external/${provider}/link`, proof, 'link');
  }

  trip(): ExternalTrip {
    const stored = localStorage.getItem(TRIP_STORAGE_KEY);

    return stored === null ? { intent: 'login' } : (JSON.parse(stored) as ExternalTrip);
  }

  /** Null once signed in. The same ticket serves again after a refusal that asks for more. */
  async enter(
    ticket: string,
    more: { password?: string; code?: string; resume?: boolean },
  ): Promise<ExternalRefusal | null> {
    try {
      await this.auth.enter('/api/auth/external/login', '/api/auth/external/token', {
        ...this.proofOf(ticket),
        ...more,
        language: this.language(),
      });
      localStorage.removeItem(TRIP_STORAGE_KEY);

      return null;
    } catch (error) {
      const body: unknown = error instanceof HttpErrorResponse ? error.error : null;
      const { error: code, email } = (body ?? {}) as Partial<ExternalRefusal>;

      return typeof code === 'string' ? { error: code, email } : { error: 'unknown' };
    }
  }

  async finishLink(ticket: string): Promise<Outcome> {
    const outcome = await this.post('/api/auth/external/link', this.proofOf(ticket));
    localStorage.removeItem(TRIP_STORAGE_KEY);

    return outcome;
  }

  mailLink(ticket: string): Promise<Outcome> {
    return this.post('/api/auth/external/mail', {
      ...this.proofOf(ticket),
      language: this.language(),
    });
  }

  /** The account a mailed link would open, or the API's error code. */
  async checkLink(token: string): Promise<{ username: string; provider: string } | string> {
    try {
      return await firstValueFrom(
        this.http.post<{ username: string; provider: string }>('/api/auth/external/mail/check', {
          token,
        }),
      );
    } catch (error) {
      const outcome = refusal(error);

      return (outcome.ok ? undefined : outcome.error) ?? 'unknown';
    }
  }

  confirmLink(token: string, code: string): Promise<Outcome> {
    return this.post('/api/auth/external/mail/confirm', { token, code });
  }

  async accounts(): Promise<readonly ExternalAccount[]> {
    return this.known.length === 0
      ? []
      : firstValueFrom(this.http.get<ExternalAccount[]>('/api/auth/external/accounts'));
  }

  /** Signs this session in again: every other one ends. */
  remove(provider: string, proof: IdentityProof): Promise<Outcome> {
    return this.post(`/api/auth/external/${provider}/remove`, proof);
  }

  private proofOf(ticket: string): { ticket: string; verifier?: string } {
    const verifier = this.trip().verifier;

    return verifier === undefined ? { ticket } : { ticket, verifier };
  }

  private async leave(
    url: string,
    body: object,
    intent: ExternalTrip['intent'],
    back?: string,
  ): Promise<Outcome> {
    try {
      const verifier = this.shell ? secret() : undefined;
      const app =
        this.shell && verifier
          ? {
              challenge: await challengeOf(verifier),
              returnUri: await this.shell.returnUri(
                this.transloco.translate('external.backToApp', {}, 'auth'),
              ),
            }
          : {};
      const answer = await firstValueFrom(
        this.http.post<{ url: string }>(url, { ...body, ...app, language: this.language() }),
      );
      localStorage.setItem(TRIP_STORAGE_KEY, JSON.stringify({ intent, back, verifier }));
      if (this.shell) {
        await this.shell.open(answer.url);
      } else {
        this.document.location.assign(answer.url);
      }

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  private async post(url: string, body: object): Promise<Outcome> {
    try {
      const answer = await firstValueFrom(this.http.post<{ token?: string } | null>(url, body));
      if (answer?.token) {
        await this.session.save(answer.token);
      }

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }
}

function secret(): string {
  return base64Url(crypto.getRandomValues(new Uint8Array(32)));
}

// PKCE's S256, RFC 7636.
async function challengeOf(verifier: string): Promise<string> {
  return base64Url(
    new Uint8Array(await crypto.subtle.digest('SHA-256', new TextEncoder().encode(verifier))),
  );
}

function base64Url(bytes: Uint8Array): string {
  return btoa(String.fromCharCode(...bytes))
    .replaceAll('+', '-')
    .replaceAll('/', '_')
    .replace(/=+$/, '');
}

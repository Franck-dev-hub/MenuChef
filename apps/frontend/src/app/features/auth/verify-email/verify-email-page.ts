import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { EmailVerificationService } from '../../../core/auth/email-verification.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { AuthCard } from '../auth-card/auth-card';
import { ResendLink } from '../resend-link/resend-link';

// Opened from the link mailed at sign-up. Only the button confirms: mail scanners open links too.
@Component({
  selector: 'app-verify-email-page',
  imports: [RouterLink, TranslocoPipe, AuthCard, Button, ResendLink],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './verify-email-page.html',
})
export class VerifyEmailPage {
  private readonly verification = inject(EmailVerificationService);
  private readonly query = inject(ActivatedRoute).snapshot.queryParamMap;
  private readonly link = {
    email: this.query.get('email') ?? '',
    expires: Number(this.query.get('_expiration')),
    hash: this.query.get('_hash') ?? '',
  };

  protected readonly language = inject(LanguageService).language;
  protected readonly email = this.link.email;
  protected readonly username = signal('');
  protected readonly pending = signal(false);
  protected readonly status = signal<'checking' | 'ready' | 'done' | 'invalid_link' | 'unknown'>(
    'checking',
  );

  constructor() {
    void this.check();
  }

  protected async confirm(): Promise<void> {
    if (this.pending()) {
      return;
    }
    this.pending.set(true);
    const outcome = await this.verification.verify(this.link);
    this.pending.set(false);
    this.status.set(outcome.ok ? 'done' : this.reason(outcome.error));
  }

  private async check(): Promise<void> {
    const account = await this.verification.check(this.link);
    if (typeof account === 'string') {
      this.status.set(this.reason(account));

      return;
    }
    this.username.set(account.username);
    this.status.set(account.verified ? 'done' : 'ready');
  }

  private reason(error?: string): 'invalid_link' | 'unknown' {
    return error === 'invalid_link' ? error : 'unknown';
  }
}

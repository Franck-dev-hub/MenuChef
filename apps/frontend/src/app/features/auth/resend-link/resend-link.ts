import { ChangeDetectionStrategy, Component, inject, input, signal } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { EmailVerificationService } from '../../../core/auth/email-verification.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';

@Component({
  selector: 'app-resend-link',
  imports: [TranslocoPipe, Button],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (sent()) {
      <p class="auth-card__notice" role="status">{{ 'auth.resend.sent' | transloco }}</p>
    } @else {
      @if (failure(); as failure) {
        <!-- t(auth.failure.too_many_attempts, auth.failure.mail_off, auth.failure.unknown) -->
        <p class="auth-card__error" role="alert">{{ 'auth.failure.' + failure | transloco }}</p>
      }
      <app-button variant="secondary" block [disabled]="pending()" (click)="send()">
        {{ 'auth.resend.submit' | transloco }}
      </app-button>
    }
  `,
  styles: ':host { display: grid; gap: var(--space-4); }',
})
export class ResendLink {
  private readonly verification = inject(EmailVerificationService);
  private readonly language = inject(LanguageService).language;

  // An email or a username, as typed in the login.
  readonly login = input.required<string>();
  protected readonly pending = signal(false);
  protected readonly sent = signal(false);
  protected readonly failure = signal<string | null>(null);

  protected async send(): Promise<void> {
    if (this.pending()) {
      return;
    }
    this.pending.set(true);
    const outcome = await this.verification.resend(this.login().trim(), this.language());
    this.pending.set(false);
    this.sent.set(outcome.ok);
    this.failure.set(outcome.ok ? null : (outcome.error ?? 'unknown'));
  }
}

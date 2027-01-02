import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconMail } from '@tabler/icons-angular';
import { AuthService } from '../../../core/auth/auth.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Field } from '../../../shared/ui/field/field';
import { AuthCard } from '../auth-card/auth-card';

@Component({
  selector: 'app-forgot-password-page',
  imports: [FormsModule, RouterLink, TranslocoPipe, AuthCard, Field, Button],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './forgot-password-page.html',
})
export class ForgotPasswordPage {
  private readonly auth = inject(AuthService);

  protected readonly language = inject(LanguageService).language;
  protected readonly mailIcon = IconMail;
  // Reached from the password change in Settings: the account is known, and Settings is the way back.
  protected readonly signedIn = this.auth.loggedIn;
  protected readonly email = signal(this.auth.user()?.email ?? '');
  protected readonly pending = signal(false);
  /** The address the link went to: the page says so whether it has an account or not. */
  protected readonly sentTo = signal<string | null>(null);
  protected readonly failure = signal<string | null>(null);
  protected readonly emailError = signal<string | null>(null);

  protected async submit(): Promise<void> {
    this.failure.set(null);
    if (this.email().trim() === '') {
      this.emailError.set('auth.errors.email.required');

      return;
    }
    this.pending.set(true);
    const outcome = await this.auth.forgot(this.email().trim(), this.language());
    this.pending.set(false);
    this.sentTo.set(outcome.ok ? this.email().trim() : null);
    this.emailError.set(outcome.ok || !outcome.errors.email ? null : 'auth.errors.email.invalid');
    this.failure.set(outcome.ok || outcome.errors.email ? null : (outcome.error ?? 'unknown'));
  }
}

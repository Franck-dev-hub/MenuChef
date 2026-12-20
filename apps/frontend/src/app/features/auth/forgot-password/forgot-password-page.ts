import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { LucideMail } from '@lucide/angular';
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
  protected readonly mailIcon = LucideMail;
  protected readonly email = signal('');
  protected readonly pending = signal(false);
  /** The address the link went to: the page says so whether it has an account or not. */
  protected readonly sentTo = signal<string | null>(null);
  protected readonly failure = signal<string | null>(null);

  protected async submit(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.auth.forgot(this.email().trim(), this.language());
    this.pending.set(false);
    this.sentTo.set(outcome.ok ? this.email().trim() : null);
    this.failure.set(outcome.ok ? null : (outcome.error ?? 'unknown'));
  }
}

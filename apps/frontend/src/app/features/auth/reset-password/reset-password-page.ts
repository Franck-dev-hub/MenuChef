import { ChangeDetectionStrategy, Component, computed, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconLock } from '@tabler/icons-angular';
import { AuthService } from '../../../core/auth/auth.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Field } from '../../../shared/ui/field/field';
import { AuthCard } from '../auth-card/auth-card';
import { passwordError } from '../auth-card/password';
import { PasswordChecklist } from '../auth-card/password-checklist';

// Opened from the mailed link, whose query carries the signed email, expiry and hash.
@Component({
  selector: 'app-reset-password-page',
  imports: [FormsModule, RouterLink, TranslocoPipe, AuthCard, Field, Button, PasswordChecklist],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './reset-password-page.html',
})
export class ResetPasswordPage {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  readonly email = input('');
  readonly expires = input('');
  readonly hash = input('');

  protected readonly language = inject(LanguageService).language;
  protected readonly lockIcon = IconLock;
  protected readonly password = signal('');
  protected readonly confirmation = signal('');
  protected readonly pending = signal(false);
  protected readonly invalidLink = signal(false);
  protected readonly failure = signal<string | null>(null);
  private readonly left = signal<ReadonlySet<string>>(new Set());
  private readonly refused = signal<{ code: string; password: string } | null>(null);

  protected readonly identity = computed(() => [this.email()]);
  protected readonly passwordError = computed(() => {
    const refused = this.refused();
    const api = refused?.password === this.password() ? refused.code : undefined;

    return this.left().has('password') || api
      ? passwordError(this.password(), this.identity(), api)
      : null;
  });

  protected readonly confirmationError = computed(() =>
    this.left().has('confirmation') && this.confirmation() !== this.password()
      ? 'auth.errors.confirmation.mismatch'
      : null,
  );

  protected leave(field: string): void {
    this.left.update((left) => new Set([...left, field]));
  }

  protected async submit(): Promise<void> {
    this.left.set(new Set(['password', 'confirmation']));
    if (this.passwordError() || this.confirmationError()) {
      return;
    }
    this.pending.set(true);
    const link = { email: this.email(), expires: Number(this.expires()), hash: this.hash() };
    const outcome = await this.auth.reset(link, this.password());
    this.pending.set(false);
    if (outcome.ok) {
      await this.router.navigate(['/', this.language(), 'login'], { queryParams: { reset: 1 } });

      return;
    }
    this.invalidLink.set(outcome.error === 'invalid_link');
    this.refused.set(
      outcome.errors.password ? { code: outcome.errors.password, password: this.password() } : null,
    );
    this.failure.set(outcome.error && outcome.error !== 'invalid_link' ? outcome.error : null);
  }
}

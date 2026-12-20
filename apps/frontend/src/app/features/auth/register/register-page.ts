import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { LucideLock, LucideMail, LucideUserRound } from '@lucide/angular';
import { AuthService, FieldErrors } from '../../../core/auth/auth.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Field } from '../../../shared/ui/field/field';
import { AuthCard } from '../auth-card/auth-card';
import { passwordError } from '../auth-card/password';
import { PasswordChecklist } from '../auth-card/password-checklist';

const USERNAME = /^[a-z0-9._-]{3,30}$/i;

@Component({
  selector: 'app-register-page',
  imports: [FormsModule, RouterLink, TranslocoPipe, AuthCard, Field, Button, PasswordChecklist],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './register-page.html',
})
export class RegisterPage {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly language = inject(LanguageService).language;
  protected readonly icons = { user: LucideUserRound, mail: LucideMail, lock: LucideLock };
  protected readonly username = signal('');
  protected readonly email = signal('');
  protected readonly password = signal('');
  protected readonly confirmation = signal('');
  protected readonly pending = signal(false);
  protected readonly failure = signal<string | null>(null);

  // Errors show once a field is left or the form is sent, and go as soon as the value changes.
  private readonly left = signal<ReadonlySet<string>>(new Set());
  private readonly refused = signal<FieldErrors & { values?: Record<string, string> }>({});

  protected readonly usernameError = computed(() => {
    const value = this.username().trim();
    if (this.refused().username && this.refused().values?.['username'] === value) {
      return `auth.errors.username.${this.refused().username}`;
    }

    return this.left().has('username') && !USERNAME.test(value)
      ? 'auth.errors.username.invalid'
      : null;
  });

  protected readonly emailError = computed(() => {
    const value = this.email().trim();
    if (this.refused().email && this.refused().values?.['email'] === value) {
      return `auth.errors.email.${this.refused().email}`;
    }

    return this.left().has('email') && !/^\S+@\S+\.\S+$/.test(value)
      ? 'auth.errors.email.invalid'
      : null;
  });

  protected readonly emailTaken = computed(() => this.emailError() === 'auth.errors.email.taken');
  protected readonly identity = computed(() => [this.username(), this.email()]);
  protected readonly passwordError = computed(() => {
    const api =
      this.refused().values?.['password'] === this.password() ? this.refused().password : undefined;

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
    this.left.set(new Set(['username', 'email', 'password', 'confirmation']));
    if (
      this.usernameError() ||
      this.emailError() ||
      this.passwordError() ||
      this.confirmationError()
    ) {
      return;
    }
    this.pending.set(true);
    const values = {
      username: this.username().trim(),
      email: this.email().trim(),
      password: this.password(),
    };
    const outcome = await this.auth.register(values);
    this.pending.set(false);
    if (outcome.ok) {
      await this.router.navigate(['/', this.language()]);

      return;
    }
    this.refused.set({ ...outcome.errors, values });
    this.failure.set(outcome.error ?? null);
  }
}

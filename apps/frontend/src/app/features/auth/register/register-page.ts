import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconLock, IconMail, IconUser } from '@tabler/icons-angular';
import { AuthService, FieldErrors } from '../../../core/auth/auth.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Field } from '../../../shared/ui/field/field';
import { AuthCard } from '../auth-card/auth-card';
import { passwordError } from '../auth-card/password';
import { PasswordChecklist } from '../auth-card/password-checklist';
import { ExternalButtons } from '../external-buttons/external-buttons';
import { ResendLink } from '../resend-link/resend-link';

const USERNAME = /^[a-z0-9._-]{3,30}$/i;

@Component({
  selector: 'app-register-page',
  imports: [
    FormsModule,
    RouterLink,
    TranslocoPipe,
    AuthCard,
    Field,
    Button,
    PasswordChecklist,
    ExternalButtons,
    ResendLink,
  ],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './register-page.html',
})
export class RegisterPage {
  private readonly auth = inject(AuthService);

  protected readonly language = inject(LanguageService).language;
  protected readonly icons = { user: IconUser, mail: IconMail, lock: IconLock };
  protected readonly username = signal('');
  protected readonly email = signal('');
  protected readonly password = signal('');
  protected readonly confirmation = signal('');
  protected readonly pending = signal(false);
  protected readonly failure = signal<string | null>(null);
  protected readonly sentTo = signal<string | null>(null);

  // Errors show once a field is left or the form is sent, and go as soon as the value changes.
  protected readonly sent = signal(false);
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

    // Leaving an empty field says nothing yet, sending it does.
    const empty = this.sent() && this.password() === '' ? 'too_short' : undefined;

    return this.left().has('password') || api
      ? passwordError(this.password(), this.identity(), api ?? empty)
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
    this.sent.set(true);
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
    const outcome = await this.auth.register({ ...values, language: this.language() });
    this.pending.set(false);
    if (outcome.ok) {
      this.sentTo.set(values.email);

      return;
    }
    this.refused.set({ ...outcome.errors, values });
    this.failure.set(outcome.error ?? null);
  }
}

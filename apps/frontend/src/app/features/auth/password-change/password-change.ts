import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { IconLock } from '@tabler/icons-angular';
import { AuthService } from '../../../core/auth/auth.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Field } from '../../../shared/ui/field/field';
import { ToastService } from '../../../shared/ui/toast/toast.service';
import { passwordError } from '../auth-card/password';
import { PasswordChecklist } from '../auth-card/password-checklist';

// The Password row of the Security section, and its dialog.
@Component({
  selector: 'app-password-change',
  imports: [FormsModule, RouterLink, TranslocoPipe, Button, Dialog, Field, PasswordChecklist],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './password-change.html',
  styleUrl: '../account/account-dialog.css',
})
export class PasswordChange {
  private readonly auth = inject(AuthService);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly language = inject(LanguageService).language;
  protected readonly lockIcon = IconLock;
  protected readonly hasPassword = computed(() => this.auth.user()?.hasPassword !== false);
  protected readonly opened = signal(false);
  protected readonly current = signal('');
  protected readonly password = signal('');
  protected readonly confirmation = signal('');
  protected readonly pending = signal(false);
  protected readonly failure = signal<string | null>(null);
  private readonly left = signal<ReadonlySet<string>>(new Set());
  private readonly refused = signal<{ code: string; password: string } | null>(null);

  protected readonly identity = computed(() => {
    const user = this.auth.user();

    return user ? [user.email, user.username] : [];
  });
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

  // Without a password yet, the reset link is what creates one.
  protected async create(): Promise<void> {
    const email = this.auth.user()?.email ?? '';
    this.pending.set(true);
    const outcome = await this.auth.forgot(email, this.language());
    this.pending.set(false);
    this.toasts.show(
      this.transloco.translate(
        outcome.ok ? 'changeEmail.sent' : 'failure.unknown',
        { email },
        'auth',
      ),
      { tone: outcome.ok ? 'success' : 'danger' },
    );
  }

  protected open(): void {
    this.opened.set(true);
  }

  protected close(): void {
    this.opened.set(false);
    this.current.set('');
    this.password.set('');
    this.confirmation.set('');
    this.failure.set(null);
    this.refused.set(null);
    this.left.set(new Set());
  }

  protected leave(field: string): void {
    this.left.update((left) => new Set([...left, field]));
  }

  protected async submit(): Promise<void> {
    this.left.set(new Set(['password', 'confirmation']));
    if (this.passwordError() || this.confirmationError()) {
      return;
    }
    this.pending.set(true);
    const outcome = await this.auth.changePassword(this.current(), this.password());
    this.pending.set(false);
    if (outcome.ok) {
      this.close();
      this.toasts.show(this.transloco.translate('changePassword.done', {}, 'auth'), {
        tone: 'success',
      });

      return;
    }
    this.refused.set(
      outcome.errors.password ? { code: outcome.errors.password, password: this.password() } : null,
    );
    this.failure.set(outcome.error ?? null);
  }
}

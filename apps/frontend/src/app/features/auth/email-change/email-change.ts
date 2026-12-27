import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TranslocoPipe } from '@jsverse/transloco';
import { LucideKeyRound, LucideLock, LucideMail } from '@lucide/angular';
import { AuthService, FieldErrors } from '../../../core/auth/auth.service';
import { TwoFactorService } from '../../../core/auth/two-factor.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Field } from '../../../shared/ui/field/field';

// The Email row of the Profile section, and the dialog that moves the account to a new address.
@Component({
  selector: 'app-email-change',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, Field],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './email-change.html',
  styleUrl: '../account/account-dialog.css',
})
export class EmailChange {
  private readonly auth = inject(AuthService);
  private readonly twoFactor = inject(TwoFactorService);
  private readonly language = inject(LanguageService).language;

  protected readonly user = this.auth.user;
  protected readonly icons = { mail: LucideMail, lock: LucideLock, code: LucideKeyRound };
  protected readonly opened = signal(false);
  /** Asked only once 2FA is on, as the API does. */
  protected readonly needsCode = signal(false);
  protected readonly email = signal('');
  protected readonly password = signal('');
  protected readonly code = signal('');
  protected readonly pending = signal(false);
  protected readonly errors = signal<FieldErrors>({});
  protected readonly failure = signal<string | null>(null);
  /** The address the link went to: the dialog then says where to look. */
  protected readonly sentTo = signal<string | null>(null);

  protected async open(): Promise<void> {
    this.opened.set(true);
    const state = await this.twoFactor.state();
    this.needsCode.set(state.ok && state.value.on);
  }

  protected close(): void {
    this.opened.set(false);
    this.sentTo.set(null);
    this.email.set('');
    this.password.set('');
    this.code.set('');
    this.errors.set({});
    this.failure.set(null);
  }

  protected async submit(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.auth.changeEmail({
      email: this.email(),
      password: this.password(),
      code: this.code().trim(),
      language: this.language(),
    });
    this.pending.set(false);
    if (outcome.ok) {
      this.sentTo.set(this.email().trim().toLowerCase());

      return;
    }
    this.errors.set(outcome.errors);
    this.failure.set(outcome.error ?? null);
  }
}

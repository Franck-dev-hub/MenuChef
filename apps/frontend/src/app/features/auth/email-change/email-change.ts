import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TranslocoPipe } from '@jsverse/transloco';
import { IconMail } from '@tabler/icons-angular';
import { AuthService, FieldErrors } from '../../../core/auth/auth.service';
import { NO_PROOF } from '../../../core/auth/identity-proof';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Field } from '../../../shared/ui/field/field';
import { IdentityFields } from '../identity-fields/identity-fields';

// The Email row of the Profile section, and the dialog that moves the account to a new address.
@Component({
  selector: 'app-email-change',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, Field, IdentityFields],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './email-change.html',
  styleUrl: '../account/account-dialog.css',
})
export class EmailChange {
  private readonly auth = inject(AuthService);
  private readonly language = inject(LanguageService).language;

  protected readonly user = this.auth.user;
  protected readonly icons = { mail: IconMail };
  protected readonly opened = signal(false);
  protected readonly email = signal('');
  protected readonly proof = signal(NO_PROOF);
  protected readonly pending = signal(false);
  protected readonly errors = signal<FieldErrors>({});
  protected readonly failure = signal<string | null>(null);
  /** The address the link went to: the dialog then says where to look. */
  protected readonly sentTo = signal<string | null>(null);

  protected open(): void {
    this.opened.set(true);
  }

  protected close(): void {
    this.opened.set(false);
    this.sentTo.set(null);
    this.email.set('');
    this.proof.set(NO_PROOF);
    this.errors.set({});
    this.failure.set(null);
  }

  protected async submit(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.auth.changeEmail({
      email: this.email(),
      ...this.proof(),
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

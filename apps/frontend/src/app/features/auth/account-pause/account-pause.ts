import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { AuthService } from '../../../core/auth/auth.service';
import { NO_PROOF } from '../../../core/auth/identity-proof';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { ToastService } from '../../../shared/ui/toast/toast.service';
import { IdentityFields } from '../identity-fields/identity-fields';

// The danger zone's pause: every session ends, and the next login takes the account back.
@Component({
  selector: 'app-account-pause',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, IdentityFields],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './account-pause.html',
  styleUrl: '../account/account-dialog.css',
})
export class AccountPause {
  private readonly auth = inject(AuthService);
  private readonly language = inject(LanguageService).language;
  private readonly router = inject(Router);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly opened = signal(false);
  protected readonly proof = signal(NO_PROOF);
  protected readonly pending = signal(false);
  protected readonly failure = signal<string | null>(null);

  protected open(): void {
    this.opened.set(true);
  }

  protected close(): void {
    this.opened.set(false);
    this.proof.set(NO_PROOF);
    this.failure.set(null);
  }

  protected async submit(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.auth.pauseAccount(this.proof());
    this.pending.set(false);
    if (!outcome.ok) {
      this.failure.set(outcome.error ?? 'unknown');

      return;
    }
    this.opened.set(false);
    await this.router.navigate(['/', this.language()]);
    this.toasts.show(this.transloco.translate('pauseAccount.done', {}, 'auth'), {
      tone: 'success',
    });
  }
}

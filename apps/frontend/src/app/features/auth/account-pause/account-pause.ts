import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { LucideKeyRound, LucideLock } from '@lucide/angular';
import { AuthService } from '../../../core/auth/auth.service';
import { TwoFactorService } from '../../../core/auth/two-factor.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Field } from '../../../shared/ui/field/field';
import { ToastService } from '../../../shared/ui/toast/toast.service';

// The danger zone's pause: every session ends, and the next login takes the account back.
@Component({
  selector: 'app-account-pause',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, Field],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './account-pause.html',
  styleUrl: '../account/account-dialog.css',
})
export class AccountPause {
  private readonly auth = inject(AuthService);
  private readonly twoFactor = inject(TwoFactorService);
  private readonly language = inject(LanguageService).language;
  private readonly router = inject(Router);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly icons = { lock: LucideLock, code: LucideKeyRound };
  protected readonly opened = signal(false);
  protected readonly needsCode = signal(false);
  protected readonly password = signal('');
  protected readonly code = signal('');
  protected readonly pending = signal(false);
  protected readonly failure = signal<string | null>(null);

  protected async open(): Promise<void> {
    this.opened.set(true);
    const state = await this.twoFactor.state();
    this.needsCode.set(state.ok && state.value.on);
  }

  protected close(): void {
    this.opened.set(false);
    this.password.set('');
    this.code.set('');
    this.failure.set(null);
  }

  protected async submit(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.auth.pauseAccount({
      password: this.password(),
      code: this.code().trim(),
    });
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

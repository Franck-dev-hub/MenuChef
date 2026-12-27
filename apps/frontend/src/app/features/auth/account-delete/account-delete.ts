import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { LucideKeyRound, LucideLock, LucideTriangleAlert, LucideUser } from '@lucide/angular';
import { AuthService } from '../../../core/auth/auth.service';
import { TwoFactorService } from '../../../core/auth/two-factor.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Field } from '../../../shared/ui/field/field';
import { Icon } from '../../../shared/ui/icon/icon';
import { ToastService } from '../../../shared/ui/toast/toast.service';

// The row of the danger zone, and the dialog that deletes the account for good.
@Component({
  selector: 'app-account-delete',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, Field, Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './account-delete.html',
  styleUrl: '../account/account-dialog.css',
})
export class AccountDelete {
  private readonly auth = inject(AuthService);
  private readonly twoFactor = inject(TwoFactorService);
  private readonly language = inject(LanguageService).language;
  private readonly router = inject(Router);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly user = this.auth.user;
  protected readonly icons = {
    user: LucideUser,
    lock: LucideLock,
    code: LucideKeyRound,
    warning: LucideTriangleAlert,
  };
  protected readonly opened = signal(false);
  protected readonly needsCode = signal(false);
  protected readonly confirmation = signal('');
  protected readonly password = signal('');
  protected readonly code = signal('');
  protected readonly pending = signal(false);
  protected readonly failure = signal<string | null>(null);
  /** The button wakes only once the username is typed again, exactly. */
  protected readonly confirmed = computed(() => this.confirmation() === this.user()?.username);

  protected async open(): Promise<void> {
    this.opened.set(true);
    const state = await this.twoFactor.state();
    this.needsCode.set(state.ok && state.value.on);
  }

  protected close(): void {
    this.opened.set(false);
    this.confirmation.set('');
    this.password.set('');
    this.code.set('');
    this.failure.set(null);
  }

  protected async submit(): Promise<void> {
    if (!this.confirmed()) {
      return;
    }
    this.pending.set(true);
    const outcome = await this.auth.deleteAccount({
      confirmation: this.confirmation(),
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
    this.toasts.show(this.transloco.translate('deleteAccount.done', {}, 'auth'), {
      tone: 'success',
    });
  }
}

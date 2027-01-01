import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { AuthService } from '../../../core/auth/auth.service';
import { ExternalAccount, ExternalLoginService } from '../../../core/auth/external-login.service';
import { NO_PROOF } from '../../../core/auth/identity-proof';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { ToastService } from '../../../shared/ui/toast/toast.service';
import { IdentityFields } from '../identity-fields/identity-fields';

// One row per outside account that opens this one, or could. None without a provider.
@Component({
  selector: 'app-external-accounts',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, IdentityFields],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './external-accounts.html',
  styleUrl: '../account/account-dialog.css',
})
export class ExternalAccounts {
  private readonly external = inject(ExternalLoginService);
  private readonly user = inject(AuthService).user;
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly accounts = signal<readonly ExternalAccount[]>([]);
  /** The one whose dialog is open. */
  protected readonly current = signal<ExternalAccount | null>(null);
  protected readonly proof = signal(NO_PROOF);
  protected readonly pending = signal(false);
  protected readonly failure = signal<string | null>(null);
  /** The last way in stays until a password exists, as the API says too. */
  protected readonly stuck = computed(
    () =>
      this.current()?.account != null &&
      this.user()?.hasPassword === false &&
      this.accounts().filter((account) => account.account !== null).length === 1,
  );

  constructor() {
    void this.load();
  }

  /** An app too old to come back from the browser can still remove one. */
  protected actionable(account: ExternalAccount): boolean {
    return account.account !== null || this.external.possible;
  }

  protected close(): void {
    this.current.set(null);
    this.proof.set(NO_PROOF);
    this.failure.set(null);
  }

  protected async submit(account: ExternalAccount): Promise<void> {
    this.pending.set(true);
    const removing = account.account !== null;
    const outcome = await (removing
      ? this.external.remove(account.provider, this.proof())
      : this.external.link(account.provider, this.proof()));
    this.pending.set(false);
    if (!outcome.ok) {
      this.failure.set(outcome.error ?? 'unknown');

      return;
    }
    this.close();
    if (removing) {
      await this.load();
      this.toasts.show(this.transloco.translate('external.removed', {}, 'auth'), {
        tone: 'success',
      });
    }
  }

  private async load(): Promise<void> {
    try {
      this.accounts.set(await this.external.accounts());
    } catch {
      this.accounts.set([]);
    }
  }
}

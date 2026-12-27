import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TranslocoPipe } from '@jsverse/transloco';
import { LucideKeyRound, LucideLock } from '@lucide/angular';
import { AccountDataService } from '../../../core/auth/account-data.service';
import { TwoFactorService } from '../../../core/auth/two-factor.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Field } from '../../../shared/ui/field/field';

// The data row: a copy of everything the account holds, as one JSON file.
@Component({
  selector: 'app-account-export',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, Field],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './account-export.html',
  styleUrl: '../account/account-dialog.css',
})
export class AccountExport {
  private readonly data = inject(AccountDataService);
  private readonly twoFactor = inject(TwoFactorService);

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

  // The download is the answer: no toast.
  protected async submit(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.data.exportData({
      password: this.password(),
      code: this.code().trim(),
    });
    this.pending.set(false);
    if (outcome.ok) {
      this.close();

      return;
    }
    this.failure.set(outcome.error ?? 'unknown');
  }
}

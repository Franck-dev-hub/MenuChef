import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TranslocoPipe } from '@jsverse/transloco';
import { AccountDataService } from '../../../core/auth/account-data.service';
import { NO_PROOF } from '../../../core/auth/identity-proof';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { IdentityFields } from '../identity-fields/identity-fields';

// The data row: a copy of everything the account holds, as one JSON file.
@Component({
  selector: 'app-account-export',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, IdentityFields],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './account-export.html',
  styleUrl: '../account/account-dialog.css',
})
export class AccountExport {
  private readonly data = inject(AccountDataService);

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

  // The download is the answer: no toast.
  protected async submit(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.data.exportData(this.proof());
    this.pending.set(false);
    if (outcome.ok) {
      this.close();

      return;
    }
    this.failure.set(outcome.error ?? 'unknown');
  }
}

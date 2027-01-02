import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconAlertTriangle, IconCircleCheck, IconCircleX, IconKey } from '@tabler/icons-angular';
import { AuthService } from '../../../core/auth/auth.service';
import { NO_PROOF } from '../../../core/auth/identity-proof';
import {
  TwoFactorFailure,
  TwoFactorService,
  TwoFactorSetup,
  TwoFactorState,
} from '../../../core/auth/two-factor.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Field } from '../../../shared/ui/field/field';
import { Icon } from '../../../shared/ui/icon/icon';
import { IdentityFields } from '../identity-fields/identity-fields';

// The 2FA rows of the Security section, and their dialogs.
@Component({
  selector: 'app-two-factor-settings',
  imports: [FormsModule, TranslocoPipe, Field, Button, Dialog, Icon, IdentityFields],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './two-factor-settings.html',
  styleUrl: './two-factor-settings.css',
})
export class TwoFactorSettings {
  private readonly twoFactor = inject(TwoFactorService);
  private readonly user = inject(AuthService).user;

  protected readonly icons = {
    code: IconKey,
    on: IconCircleCheck,
    off: IconCircleX,
    warning: IconAlertTriangle,
  };
  protected readonly state = signal<TwoFactorState | null>(null);
  /** The secret to scan: 2FA stays off until a first code from the app confirms it. */
  protected readonly setup = signal<TwoFactorSetup | null>(null);
  /** Shown once, after turning it on or renewing them: the API keeps only their hashes. */
  protected readonly backupCodes = signal<readonly string[] | null>(null);
  /** The key stays hidden until asked: anyone glancing at the screen could copy it. */
  protected readonly showKey = signal(false);
  protected readonly code = signal('');
  protected readonly proof = signal(NO_PROOF);
  protected readonly failure = signal<TwoFactorFailure | null>(null);
  protected readonly pending = signal(false);
  /** The open dialog: each step asks for a code, so only one at a time. */
  protected readonly dialog = signal<'start' | 'setup' | 'renew' | 'disable' | null>(null);
  protected readonly admin = computed(() => this.user()?.roles.includes('ROLE_ADMIN') ?? false);

  constructor() {
    void this.load();
  }

  protected async start(): Promise<void> {
    await this.run(async () => {
      const answer = await this.twoFactor.start(this.proof());
      if (answer.ok) {
        this.proof.set(NO_PROOF);
        this.setup.set(answer.value);
        this.dialog.set('setup');
      }

      return answer;
    });
  }

  protected async confirm(): Promise<void> {
    await this.showCodes(() => this.twoFactor.confirm(this.code().trim()));
  }

  protected async renew(): Promise<void> {
    await this.showCodes(() => this.twoFactor.renewBackupCodes(this.code().trim()));
  }

  protected async disable(): Promise<void> {
    await this.run(async () => {
      const answer = await this.twoFactor.disable(this.proof());
      if (answer.ok) {
        this.close();
      }

      return answer;
    });
  }

  /** In groups of 4, as authenticator apps show keys: easier to type without a slip. */
  protected grouped(secret: string): string {
    return secret.match(/.{1,4}/g)?.join(' ') ?? secret;
  }

  protected open(dialog: 'start' | 'renew' | 'disable'): void {
    this.dialog.set(dialog);
    this.failure.set(null);
  }

  /** Cancel, Done, Escape or the backdrop: the state reloads, as codes may have changed. */
  protected close(): void {
    const changed = this.backupCodes() !== null || this.dialog() === 'disable';
    this.dialog.set(null);
    this.setup.set(null);
    this.backupCodes.set(null);
    this.showKey.set(false);
    this.proof.set(NO_PROOF);
    this.code.set('');
    this.failure.set(null);
    if (changed) {
      void this.load();
    }
  }

  private async showCodes(ask: () => ReturnType<TwoFactorService['confirm']>): Promise<void> {
    await this.run(async () => {
      const answer = await ask();
      if (answer.ok) {
        this.backupCodes.set(answer.value);
      }

      return answer;
    });
  }

  private async run(
    action: () => Promise<{ ok: boolean; error?: TwoFactorFailure }>,
  ): Promise<void> {
    this.pending.set(true);
    const answer = await action();
    this.pending.set(false);
    this.failure.set(answer.ok ? null : (answer.error ?? 'unknown'));
    if (answer.ok) {
      this.code.set('');
    }
  }

  private async load(): Promise<void> {
    const answer = await this.twoFactor.state();
    this.state.set(answer.ok ? answer.value : null);
    this.failure.set(answer.ok ? null : answer.error);
  }
}

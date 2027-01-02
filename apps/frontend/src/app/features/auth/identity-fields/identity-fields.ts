import {
  ChangeDetectionStrategy,
  Component,
  computed,
  inject,
  input,
  model,
  signal,
} from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TranslocoPipe } from '@jsverse/transloco';
import { IconKey, IconLock, IconMail } from '@tabler/icons-angular';
import { AuthService } from '../../../core/auth/auth.service';
import { IdentityProof } from '../../../core/auth/identity-proof';
import { TwoFactorService } from '../../../core/auth/two-factor.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Field } from '../../../shared/ui/field/field';

// What every sensitive change asks: the password, or a mailed code without one, then the 2FA code.
@Component({
  selector: 'app-identity-fields',
  imports: [FormsModule, TranslocoPipe, Button, Field],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './identity-fields.html',
  styleUrl: '../account/account-dialog.css',
})
export class IdentityFields {
  private readonly auth = inject(AuthService);
  private readonly twoFactor = inject(TwoFactorService);
  private readonly language = inject(LanguageService).language;

  readonly proof = model.required<IdentityProof>();
  /** The API's code for the last try. */
  readonly failure = input<string | null>(null);
  protected readonly icons = { lock: IconLock, code: IconKey, mail: IconMail };
  protected readonly hasPassword = computed(() => this.auth.user()?.hasPassword !== false);
  /** Asked only once 2FA is on, as the API does. */
  protected readonly needsCode = signal(false);
  protected readonly sent = signal(false);
  protected readonly pending = signal(false);
  private readonly mailFailure = signal<string | null>(null);
  protected readonly general = computed(() => {
    const failure = this.mailFailure() ?? this.failure();

    return ['too_many_attempts', 'mail_off', 'mail_failed', 'unknown'].find(
      (code) => code === failure,
    );
  });

  constructor() {
    void this.load();
  }

  protected change(part: Partial<IdentityProof>): void {
    this.proof.update((proof) => ({ ...proof, ...part }));
  }

  protected async send(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.auth.mailCode(this.language());
    this.pending.set(false);
    this.sent.set(outcome.ok);
    this.mailFailure.set(outcome.ok ? null : (outcome.error ?? 'unknown'));
  }

  private async load(): Promise<void> {
    const state = await this.twoFactor.state();
    this.needsCode.set(state.ok && state.value.on);
  }
}

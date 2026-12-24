import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { toObservable, toSignal } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { LucideAtSign } from '@lucide/angular';
import { debounceTime, distinctUntilChanged, from, map, of, switchMap } from 'rxjs';
import { AuthService } from '../../../core/auth/auth.service';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Field } from '../../../shared/ui/field/field';
import { ToastService } from '../../../shared/ui/toast/toast.service';

// Long enough to skip the keys of one word, short enough to answer before the click on Save.
const CHECK_DELAY_MS = 300;

// The Username row of the Profile section, and its dialog that says whether a name is free.
@Component({
  selector: 'app-username-change',
  imports: [FormsModule, TranslocoPipe, Button, Dialog, Field],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './username-change.html',
  styleUrl: '../account/account-dialog.css',
})
export class UsernameChange {
  private readonly auth = inject(AuthService);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly user = this.auth.user;
  protected readonly icon = LucideAtSign;
  protected readonly opened = signal(false);
  protected readonly username = signal('');
  protected readonly pending = signal(false);
  /** What the API said on Save, which outranks the check made while typing. */
  private readonly refused = signal<{ name: string; error: string } | null>(null);

  private readonly name = computed(() => this.username().trim().toLowerCase());
  private readonly checked = toSignal(
    toObservable(this.name).pipe(
      debounceTime(CHECK_DELAY_MS),
      distinctUntilChanged(),
      switchMap((name) =>
        name === ''
          ? of(null)
          : from(this.auth.checkUsername(name)).pipe(map((error) => ({ name, error }))),
      ),
    ),
    { initialValue: null },
  );
  /** null while unknown, '' when free, else the reason. */
  protected readonly verdict = computed(() => {
    const name = this.name();
    const refused = this.refused();
    if (refused?.name === name) {
      return refused.error;
    }
    const checked = this.checked();

    return name !== '' && checked?.name === name ? (checked.error ?? '') : null;
  });
  protected readonly error = computed(() => {
    const verdict = this.verdict();
    if (!verdict) {
      return undefined;
    }

    return ['invalid', 'taken', 'same'].includes(verdict)
      ? `auth.errors.username.${verdict}`
      : `auth.failure.${verdict === 'too_many_attempts' ? verdict : 'unknown'}`;
  });

  protected open(): void {
    this.username.set(this.user()?.username ?? '');
    this.opened.set(true);
  }

  protected close(): void {
    this.opened.set(false);
    this.refused.set(null);
  }

  protected async submit(): Promise<void> {
    const name = this.name();
    this.pending.set(true);
    const outcome = await this.auth.changeUsername(name);
    this.pending.set(false);
    if (outcome.ok) {
      this.close();
      this.toasts.show(this.transloco.translate('changeUsername.done', {}, 'auth'), {
        tone: 'success',
      });

      return;
    }
    this.refused.set({ name, error: outcome.errors.username ?? outcome.error ?? 'unknown' });
  }
}

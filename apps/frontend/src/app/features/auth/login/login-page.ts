import {
  booleanAttribute,
  ChangeDetectionStrategy,
  Component,
  computed,
  inject,
  input,
  signal,
} from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconKey, IconLock, IconUser } from '@tabler/icons-angular';
import { AuthService, LoginFailure } from '../../../core/auth/auth.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { NativeSession } from '../../../core/platform/native-session';
import { Button } from '../../../shared/ui/button/button';
import { Checkbox } from '../../../shared/ui/checkbox/checkbox';
import { Field } from '../../../shared/ui/field/field';
import { AuthCard } from '../auth-card/auth-card';
import { ExternalButtons } from '../external-buttons/external-buttons';
import { ResendLink } from '../resend-link/resend-link';

@Component({
  selector: 'app-login-page',
  imports: [
    FormsModule,
    RouterLink,
    TranslocoPipe,
    AuthCard,
    Field,
    Button,
    Checkbox,
    ExternalButtons,
    ResendLink,
  ],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './login-page.html',
})
export class LoginPage {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  readonly back = input<string>();
  /** Set by the reset page, to say the new password is in place. */
  readonly reset = input(false, { transform: booleanAttribute });
  private readonly languages = inject(LanguageService);
  protected readonly language = this.languages.language;
  protected readonly icons = { user: IconUser, lock: IconLock, code: IconKey };
  protected readonly email = signal('');
  protected readonly password = signal('');
  protected readonly remember = signal(false);
  /** Set once the API asked for it: the right password of an account with 2FA. */
  protected readonly asksCode = signal(false);
  protected readonly code = signal('');
  // A native build always stays logged in: its token lasts 30 days from the last use.
  protected readonly native = inject(NativeSession).native;
  protected readonly failure = signal<LoginFailure | null>(null);
  protected readonly pending = signal(false);
  // An empty field is not a wrong password: it is said under the field, and nothing is sent.
  private readonly sent = signal(false);
  protected readonly loginMissing = computed(() => this.sent() && this.email().trim() === '');
  protected readonly passwordMissing = computed(() => this.sent() && this.password() === '');
  /** Set once the API said the account is paused or awaits deletion: the next submit undoes it. */
  protected readonly resume = signal<'account_paused' | 'account_deleting' | null>(null);

  protected async submit(): Promise<void> {
    this.sent.set(true);
    if (this.loginMissing() || this.passwordMissing()) {
      this.failure.set(null);

      return;
    }
    this.pending.set(true);
    const code = this.asksCode() ? this.code().trim() : undefined;
    const failure = await this.auth.login(
      this.email(),
      this.password(),
      this.remember(),
      code,
      this.resume() !== null,
    );
    this.pending.set(false);
    // The second step sends the email and password again, with the code: the API keeps no state.
    if (failure === 'code_required') {
      this.asksCode.set(true);

      return;
    }
    if (failure === 'account_paused' || failure === 'account_deleting') {
      this.resume.set(failure);
    }
    this.failure.set(failure);
    if (failure === null) {
      // Only a path of this app: an absolute URL in ?back= would send the user elsewhere.
      const back = this.back() ?? '';
      const safe = back.startsWith('/') && !back.startsWith('//');
      // The account's language replaces the page's at login only: afterwards the address wins.
      const own = this.auth.user()?.language;
      await this.router.navigateByUrl(
        this.languages.under(safe ? back : `/${this.language()}`, own),
      );
    }
  }
}

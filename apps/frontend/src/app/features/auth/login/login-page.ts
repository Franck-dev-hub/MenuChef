import {
  booleanAttribute,
  ChangeDetectionStrategy,
  Component,
  inject,
  input,
  signal,
} from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { LucideLock, LucideMail } from '@lucide/angular';
import { AuthService, LoginFailure } from '../../../core/auth/auth.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Checkbox } from '../../../shared/ui/checkbox/checkbox';
import { Field } from '../../../shared/ui/field/field';
import { AuthCard } from '../auth-card/auth-card';

@Component({
  selector: 'app-login-page',
  imports: [FormsModule, RouterLink, TranslocoPipe, AuthCard, Field, Button, Checkbox],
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
  protected readonly language = inject(LanguageService).language;
  protected readonly icons = { mail: LucideMail, lock: LucideLock };
  protected readonly email = signal('');
  protected readonly password = signal('');
  protected readonly remember = signal(false);
  protected readonly failure = signal<LoginFailure | null>(null);
  protected readonly pending = signal(false);

  protected async submit(): Promise<void> {
    this.pending.set(true);
    this.failure.set(await this.auth.login(this.email(), this.password(), this.remember()));
    this.pending.set(false);
    if (this.failure() === null) {
      // Only a path of this app: an absolute URL in ?back= would send the user elsewhere.
      const back = this.back() ?? '';
      const safe = back.startsWith('/') && !back.startsWith('//');
      await this.router.navigateByUrl(safe ? back : `/${this.language()}`);
    }
  }
}

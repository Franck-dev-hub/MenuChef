import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TranslocoPipe, TranslocoService, provideTranslocoScope } from '@jsverse/transloco';
import { IconKey, IconLock } from '@tabler/icons-angular';
import { AuthService } from '../../../core/auth/auth.service';
import { ExternalLoginService } from '../../../core/auth/external-login.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Field } from '../../../shared/ui/field/field';
import { ToastService } from '../../../shared/ui/toast/toast.service';
import { AuthCard } from '../auth-card/auth-card';

// After these, the login starts over. The others ask for one more thing.
const ENDS = [
  'expired',
  'cancelled',
  'provider',
  'no_verified_email',
  'already_linked',
  'taken',
  'account_suspended',
  'mail_off',
];

const TRIES = [
  'invalid_credentials',
  'invalid_code',
  'account_paused',
  'account_deleting',
  'too_many_attempts',
  'mail_failed',
];

// Where the provider sends the user back, with a one-time code or the reason it has none.
@Component({
  selector: 'app-external-login-page',
  imports: [FormsModule, RouterLink, TranslocoPipe, AuthCard, Button, Field],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './external-login-page.html',
})
export class ExternalLoginPage {
  private readonly external = inject(ExternalLoginService);
  private readonly router = inject(Router);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);
  private readonly query = inject(ActivatedRoute).snapshot.queryParamMap;
  private readonly ticket = this.query.get('code') ?? '';
  private readonly trip = this.external.trip();

  private readonly auth = inject(AuthService);
  private readonly languages = inject(LanguageService);
  protected readonly language = this.languages.language;
  protected readonly icons = { lock: IconLock, code: IconKey };
  protected readonly linking = this.trip.intent === 'link';
  /** The address of the account already here, whose owner must prove it is theirs. */
  protected readonly taken = signal<string | null>(null);
  protected readonly asksCode = signal(false);
  protected readonly resume = signal<'account_paused' | 'account_deleting' | null>(null);
  protected readonly password = signal('');
  protected readonly code = signal('');
  protected readonly pending = signal(true);
  protected readonly failure = signal<string | null>(null);
  protected readonly mailedTo = signal<string | null>(null);
  /** A link never tries again here: its ticket served, whatever the answer. */
  protected readonly over = computed(
    () => (this.linking && this.failure() !== null) || ENDS.includes(this.failure() ?? ''),
  );

  constructor() {
    const error = this.query.get('error');
    if (this.ticket === '') {
      this.pending.set(false);
      this.failure.set(ENDS.find((code) => code === error) ?? 'expired');
    } else {
      void (this.linking ? this.link() : this.submit());
    }
  }

  protected async submit(): Promise<void> {
    this.pending.set(true);
    const refused = await this.external.enter(this.ticket, {
      password: this.password() || undefined,
      code: this.code().trim() || undefined,
      resume: this.resume() !== null || undefined,
    });
    this.pending.set(false);
    if (refused === null) {
      // Only a path of this app: an absolute URL in ?back= would send the user elsewhere.
      const back = this.trip.back ?? '';
      const safe = back.startsWith('/') && !back.startsWith('//');
      const own = this.auth.user()?.language;
      await this.router.navigateByUrl(
        this.languages.under(safe ? back : `/${this.language()}`, own),
        {
          replaceUrl: true,
        },
      );

      return;
    }
    if (refused.error === 'link_needed') {
      this.taken.set(refused.email ?? '');
    } else if (refused.error === 'code_required') {
      this.asksCode.set(true);
    } else if (refused.error === 'account_paused' || refused.error === 'account_deleting') {
      this.resume.set(refused.error);
    }
    const quiet = refused.error === 'link_needed' || refused.error === 'code_required';
    this.failure.set(quiet ? null : this.known(refused.error));
  }

  protected async mail(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.external.mailLink(this.ticket);
    this.pending.set(false);
    this.failure.set(outcome.ok ? null : this.known(outcome.error));
    this.mailedTo.set(outcome.ok ? this.taken() : null);
  }

  private async link(): Promise<void> {
    const outcome = await this.external.finishLink(this.ticket);
    this.pending.set(false);
    if (!outcome.ok) {
      this.failure.set(this.known(outcome.error));

      return;
    }
    await this.router.navigate(['/', this.language(), 'settings'], { replaceUrl: true });
    this.toasts.show(this.transloco.translate('external.linked', {}, 'auth'), { tone: 'success' });
  }

  private known(error?: string): string {
    return [...TRIES, ...ENDS].find((code) => code === error) ?? 'unknown';
  }
}

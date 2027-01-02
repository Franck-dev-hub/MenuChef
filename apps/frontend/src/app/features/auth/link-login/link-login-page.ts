import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconKey } from '@tabler/icons-angular';
import { ExternalLoginService } from '../../../core/auth/external-login.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Field } from '../../../shared/ui/field/field';
import { AuthCard } from '../auth-card/auth-card';

const ENDS = ['invalid_link', 'already_linked', 'unknown'];

// Opened from a mailed link. Only the button confirms: mail scanners open links too.
@Component({
  selector: 'app-link-login-page',
  imports: [FormsModule, RouterLink, TranslocoPipe, AuthCard, Button, Field],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './link-login-page.html',
})
export class LinkLoginPage {
  private readonly external = inject(ExternalLoginService);
  private readonly token = inject(ActivatedRoute).snapshot.queryParamMap.get('token') ?? '';

  protected readonly language = inject(LanguageService).language;
  protected readonly codeIcon = IconKey;
  protected readonly account = signal<{ username: string; provider: string } | null>(null);
  protected readonly asksCode = signal(false);
  protected readonly code = signal('');
  protected readonly pending = signal(false);
  protected readonly status = signal<'checking' | 'ready' | 'done' | 'over'>('checking');
  protected readonly failure = signal<string | null>(null);

  constructor() {
    void this.check();
  }

  protected async confirm(): Promise<void> {
    if (this.pending()) {
      return;
    }
    this.pending.set(true);
    const outcome = await this.external.confirmLink(this.token, this.code().trim());
    this.pending.set(false);
    if (outcome.ok) {
      this.status.set('done');
    } else if (outcome.error === 'code_required') {
      this.asksCode.set(true);
    } else {
      this.refuse(outcome.error);
    }
  }

  private async check(): Promise<void> {
    const account = await this.external.checkLink(this.token);
    if (typeof account === 'string') {
      this.refuse(account);

      return;
    }
    this.account.set(account);
    this.status.set('ready');
  }

  private refuse(error?: string): void {
    if (error === 'invalid_code' || error === 'too_many_attempts') {
      this.failure.set(error);

      return;
    }
    this.failure.set(ENDS.find((code) => code === error) ?? 'unknown');
    this.status.set('over');
  }
}

import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { AuthService } from '../../../core/auth/auth.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { AuthCard } from '../auth-card/auth-card';

// Opened from the link mailed to the new address: its query carries both addresses, the expiry and the hash.
@Component({
  selector: 'app-confirm-email-page',
  imports: [RouterLink, TranslocoPipe, AuthCard],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './confirm-email-page.html',
})
export class ConfirmEmailPage {
  private readonly auth = inject(AuthService);

  protected readonly language = inject(LanguageService).language;
  protected readonly status = signal<'pending' | 'done' | 'invalid_link' | 'taken' | 'unknown'>(
    'pending',
  );

  constructor() {
    const query = inject(ActivatedRoute).snapshot.queryParamMap;
    void this.confirm({
      current: query.get('current') ?? '',
      email: query.get('email') ?? '',
      expires: Number(query.get('_expiration')),
      hash: query.get('_hash') ?? '',
    });
  }

  private async confirm(link: Parameters<AuthService['confirmEmail']>[0]): Promise<void> {
    const outcome = await this.auth.confirmEmail(link);
    if (outcome.ok) {
      this.status.set('done');

      return;
    }
    const error = outcome.error;
    this.status.set(error === 'invalid_link' || error === 'taken' ? error : 'unknown');
  }
}

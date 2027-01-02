import { ChangeDetectionStrategy, Component, computed, inject, input, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconBarrierBlock } from '@tabler/icons-angular';
import { AccountService } from '../../core/account/account.service';
import { ErrorReportService } from '../../core/errors/error-report.service';
import { LastFailure } from '../../core/http/last-failure.service';
import { MaintenanceNotice } from '../../core/http/maintenance-notice.service';
import { LanguageService } from '../../core/i18n/language.service';
import { AppVersionService } from '../../core/version/app-version.service';
import { Button } from '../../shared/ui/button/button';
import { StatusPage } from '../../shared/ui/status-page/status-page';

export const ERROR_CODES = ['400', '403', '404', '500', '503'] as const;
export type ErrorCode = (typeof ERROR_CODES)[number];

type ReportState = 'idle' | 'sending' | 'sent' | 'failed';

// One page for every error the app shows itself: the code comes from the route, 404 by default.
@Component({
  selector: 'app-error-page',
  imports: [RouterLink, TranslocoPipe, StatusPage, Button],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './error-page.html',
  styles: `
    /* Styled here, not with Button's classes: Angular drops those once no Button is on the page. */
    .error-page__home {
      display: inline-flex;
      align-items: center;
      min-height: var(--control-height);
      padding: 0 var(--space-5);
      border-radius: var(--radius-control);
      background: var(--action);
      color: var(--on-action);
      font-weight: 600;
      text-decoration: none;
    }

    @media (hover: hover) {
      .error-page__home:hover {
        background: var(--action-hover);
      }
    }

    .error-page__notice {
      flex-basis: 100%;
      margin: 0;
      color: var(--ink-soft);
    }

    .error-page__notice--failed {
      color: var(--danger);
    }
  `,
})
export class ErrorPage {
  private readonly reports = inject(ErrorReportService);
  private readonly account = inject(AccountService).account;
  private readonly lastFailure = inject(LastFailure).failure;
  private readonly version = inject(AppVersionService).version;

  /** From the route: `error/:code`, or the data of the catch-all route. */
  readonly code = input<string>('404');

  protected readonly language = inject(LanguageService).language;
  protected readonly works = IconBarrierBlock;
  protected readonly known = computed<ErrorCode>(
    () => ERROR_CODES.find((code) => code === this.code()) ?? '404',
  );
  // Maintenance is planned or a restart: nothing to report, only to retry.
  protected readonly reportable = computed(() => this.reports.enabled && this.known() !== '503');
  protected readonly notice = inject(MaintenanceNotice).notice;
  protected readonly backAt = computed(() => {
    const until = this.notice().until;

    return (
      until &&
      new Intl.DateTimeFormat(this.language(), { dateStyle: 'long', timeStyle: 'short' }).format(
        until,
      )
    );
  });
  protected readonly report = signal<ReportState>('idle');

  protected reload(): void {
    location.reload();
  }

  protected async send(): Promise<void> {
    this.report.set('sending');
    const failure = this.lastFailure();
    const sent = await this.reports.send({
      code: this.known(),
      // The path only: a query may carry a reset link's hash.
      page: location.pathname,
      referrer: document.referrer,
      occurredAt: new Date().toISOString(),
      version: this.version(),
      language: this.language(),
      userAgent: navigator.userAgent,
      viewport: `${innerWidth}x${innerHeight}`,
      account: this.account()?.name,
      lastRequest: failure
        ? `${failure.method} ${failure.path} ${failure.status} at ${failure.at}`
        : undefined,
    });
    this.report.set(sent ? 'sent' : 'failed');
  }
}

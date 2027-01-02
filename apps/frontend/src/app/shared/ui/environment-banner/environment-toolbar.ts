import {
  ChangeDetectionStrategy,
  Component,
  DOCUMENT,
  Injector,
  computed,
  inject,
  signal,
} from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, TranslocoService, provideTranslocoScope } from '@jsverse/transloco';
import { IconCheck } from '@tabler/icons-angular';
import { AccountService } from '../../../core/account/account.service';
import type { DevToolsService } from '../../../core/environment/dev-tools.service';
import { ENVIRONMENT_TOOLS } from '../../../core/environment/environment-tools';
import { LastFailure } from '../../../core/http/last-failure.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { LANGUAGES, nativeName } from '../../../core/i18n/languages';
import { ThemeChoice, ThemeService } from '../../../core/theme/theme.service';
import { AppVersionService } from '../../../core/version/app-version.service';
import { Icon } from '../icon/icon';
import { ToastService } from '../toast/toast.service';
import { THEME_ICONS, TOOLBAR_ICONS, linkIcon } from './environment-icons';
import { EnvironmentMenu } from './environment-menu';

// False in a production build, which drops the code behind it.
declare const ngDevMode: unknown;

/** The tools behind the environment banner: loaded on the first opening, so never in prod. */
@Component({
  selector: 'app-environment-toolbar',
  imports: [RouterLink, TranslocoPipe, EnvironmentMenu, Icon],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './environment-toolbar.html',
  styleUrl: './environment-toolbar.css',
})
export class EnvironmentToolbar {
  private readonly window = inject(DOCUMENT).defaultView;
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);
  protected readonly app = inject(AppVersionService);
  protected readonly failure = inject(LastFailure).failure;
  protected readonly language = inject(LanguageService);
  protected readonly theme = inject(ThemeService);
  private readonly account = inject(AccountService).account;
  protected readonly check = IconCheck;
  protected readonly themes: readonly ThemeChoice[] = ['system', 'light', 'dark'];
  /** The checkout and the tools of the dev stack, null elsewhere. */
  protected readonly dev = computed(() => this.checkout()?.tools() ?? null);
  protected readonly icons = TOOLBAR_ICONS;
  protected readonly themeIcons = THEME_ICONS;
  protected readonly linkIcon = linkIcon;
  protected readonly accounts = computed(() => this.dev()?.accounts ?? []);
  protected readonly current = computed(() => this.account()?.name ?? null);
  protected readonly commit = computed(() => this.dev()?.commit ?? this.app.commit());
  private readonly checkout = signal<DevToolsService | null>(null);

  protected readonly tools = (inject(ENVIRONMENT_TOOLS, { optional: true }) ?? []).filter((tool) =>
    tool.environments.some((environment) => environment === this.app.environment()),
  );
  protected readonly languages = LANGUAGES.map((code) => ({
    code,
    name: nativeName(code),
    // Not a flag: it names a country, not a language.
    short: code.split('-')[0].toUpperCase(),
  }));

  constructor() {
    if (ngDevMode && this.app.environment() === 'dev') {
      const injector = inject(Injector);
      void import('../../../core/environment/dev-tools.service').then(({ DevToolsService }) => {
        const service = injector.get(DevToolsService);
        this.checkout.set(service);
        void service.load();
      });
    }
  }

  protected async signInAs(username: string | null): Promise<void> {
    if (!(await this.checkout()?.signInAs(username))) {
      this.toasts.show(this.transloco.translate('environment.switchFailed', {}, 'ui'), {
        tone: 'danger',
      });
    }
  }

  protected async copyReport(): Promise<void> {
    try {
      await navigator.clipboard.writeText(this.report());
      this.toasts.show(this.transloco.translate('environment.copied', {}, 'ui'), {
        tone: 'success',
      });
    } catch {
      this.toasts.show(this.transloco.translate('environment.copyFailed', {}, 'ui'), {
        tone: 'danger',
      });
    }
  }

  private report(): string {
    const failure = this.failure();

    return [
      // The path only: a query may carry a reset link's hash.
      `Page: ${this.window?.location.origin}${this.window?.location.pathname}`,
      `Version: ${this.app.version()} (${this.app.environment()}) ${this.commit()}`,
      `Browser: ${navigator.userAgent}`,
      `Screen: ${this.window?.innerWidth} x ${this.window?.innerHeight}`,
      `Theme: ${this.theme.dark() ? 'dark' : 'light'}, language: ${this.language.language()}`,
      `Last API error: ${failure ? `${failure.status} ${failure.method} ${failure.path} at ${failure.at}` : 'none'}`,
    ].join('\n');
  }
}

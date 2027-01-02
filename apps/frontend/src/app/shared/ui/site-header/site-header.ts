import { ChangeDetectionStrategy, Component, computed, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { APP_PAGES } from '../../../app.pages';
import { AccountService } from '../../../core/account/account.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { LANGUAGES, Language, nativeName } from '../../../core/i18n/languages';
import { ThemeService } from '../../../core/theme/theme.service';
import { LanguageChoice, LanguageMenu } from '../language-menu/language-menu';
import { Logo } from '../logo/logo';
import { SkipLink } from '../skip-link/skip-link';
import { ThemeToggle } from '../theme-toggle/theme-toggle';

/** The bar of the pages a visitor sees: the landing and the way in, with the language and the theme. */
@Component({
  selector: 'app-site-header',
  imports: [RouterLink, TranslocoPipe, LanguageMenu, Logo, SkipLink, ThemeToggle],
  viewProviders: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { class: 'site-header' },
  templateUrl: './site-header.html',
  styleUrl: './site-header.css',
})
export class SiteHeader {
  /** The page it sits on: its own link would lead nowhere. */
  readonly current = input<'sign-in' | 'sign-up'>();

  private readonly account = inject(AccountService);
  protected readonly language = inject(LanguageService);
  protected readonly theme = inject(ThemeService);

  protected readonly root = computed(() => ['/', this.language.language()]);
  protected readonly app = computed(() => [...this.root(), APP_PAGES[0].path]);
  // Without the auth option there is no account: every way in opens the app.
  protected readonly signIn = computed(() =>
    this.account.signInPath ? [...this.root(), this.account.signInPath] : this.app(),
  );
  protected readonly signUp = computed(() =>
    this.account.signUpPath ? [...this.root(), this.account.signUpPath] : null,
  );
  protected readonly languages: readonly LanguageChoice[] = LANGUAGES.map((code) => ({
    value: code,
    label: nativeName(code),
  }));

  protected switchLanguage(code: string): void {
    void this.language.switchTo(code as Language);
  }

  protected toggleTheme(): void {
    this.theme.choice.set(this.theme.dark() ? 'light' : 'dark');
  }
}

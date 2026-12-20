import { ChangeDetectionStrategy, Component, computed, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import {
  LucideBookOpen,
  LucideCalendarDays,
  LucideChevronRight,
  LucideGlobe,
  LucideMapPin,
  LucideRefrigerator,
  LucideShieldCheck,
  LucideShoppingCart,
  LucideWallet,
} from '@lucide/angular';
import { APP_PAGES } from '../../app.pages';
import { AccountService } from '../../core/account/account.service';
import { LanguageService } from '../../core/i18n/language.service';
import { LANGUAGES, Language, nativeName } from '../../core/i18n/languages';
import { LEGAL_PAGES } from '../../core/legal/legal-pages';
import { ThemeService } from '../../core/theme/theme.service';
import { Icon } from '../../shared/ui/icon/icon';
import { LanguageChoice, LanguageMenu } from '../../shared/ui/language-menu/language-menu';
import { Logo } from '../../shared/ui/logo/logo';
import { ThemeToggle } from '../../shared/ui/theme-toggle/theme-toggle';
import { DOWNLOADS } from './downloads';
import { PLATFORM_LOGOS } from './platform-logos';

// The page at the root of each language, for visitors: the app itself sits behind an account.
@Component({
  selector: 'app-landing-page',
  imports: [RouterLink, TranslocoPipe, Icon, LanguageMenu, Logo, ThemeToggle],
  providers: [provideTranslocoScope('ui', 'legal', 'landing')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { class: 'landing' },
  templateUrl: './landing-page.html',
  styleUrls: ['./landing-page.css', './landing-cards.css'],
})
export class LandingPage {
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
  protected readonly legalPages = LEGAL_PAGES;
  protected readonly downloads = DOWNLOADS;
  protected readonly desktop = [
    { key: 'windows', name: 'Windows', url: DOWNLOADS.windows },
    { key: 'apple', name: 'macOS', url: DOWNLOADS.macos },
    { key: 'linux', name: 'Linux', url: DOWNLOADS.linux },
  ] as const;
  protected readonly desktopReady = this.desktop.some((system) => system.url !== '');
  protected readonly logos = PLATFORM_LOGOS;
  protected readonly icons = {
    chevron: LucideChevronRight,
    free: LucideWallet,
    france: LucideMapPin,
    privacy: LucideShieldCheck,
    recipes: LucideBookOpen,
    week: LucideCalendarDays,
    shopping: LucideShoppingCart,
    fridge: LucideRefrigerator,
    web: LucideGlobe,
  };

  protected switchLanguage(code: string): void {
    void this.language.switchTo(code as Language);
  }

  protected toggleTheme(): void {
    this.theme.choice.set(this.theme.dark() ? 'light' : 'dark');
  }
}

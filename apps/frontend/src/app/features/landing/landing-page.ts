import { ChangeDetectionStrategy, Component, ElementRef, computed, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconChevronRight, IconDownload, IconWorld } from '@tabler/icons-angular';
import { APP_PAGES } from '../../app.pages';
import { AccountService } from '../../core/account/account.service';
import { DownloadFormat, DownloadsService } from '../../core/downloads/downloads.service';
import { LanguageService } from '../../core/i18n/language.service';
import { LEGAL_PAGES } from '../../core/legal/legal-pages';
import { ThemeService } from '../../core/theme/theme.service';
import { Icon } from '../../shared/ui/icon/icon';
import { SiteHeader } from '../../shared/ui/site-header/site-header';
import { DOWNLOADS } from './downloads';
import { LandingPreview } from './landing-preview';
import { PLATFORM_LOGOS, PlatformLogo } from './platform-logos';

const SYSTEMS: readonly { key: string; formats: readonly DownloadFormat[] }[] = [
  { key: 'linux', formats: ['appimage', 'deb', 'rpm', 'pacman'] },
  { key: 'android', formats: ['apk'] },
  { key: 'windows', formats: ['exe'] },
  { key: 'macos', formats: ['dmg'] },
];

const FORMAT_LOGOS: Record<DownloadFormat, PlatformLogo> = {
  appimage: 'linux',
  deb: 'debian',
  rpm: 'fedora',
  pacman: 'arch',
  apk: 'android',
  exe: 'windows',
  dmg: 'apple',
};

// The page at the root of each language, for visitors: the app itself sits behind an account.
@Component({
  selector: 'app-landing-page',
  imports: [RouterLink, TranslocoPipe, Icon, LandingPreview, SiteHeader],
  providers: [provideTranslocoScope('ui', 'legal', 'landing')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { class: 'landing', '(document:click)': 'closeMenus($event)' },
  templateUrl: './landing-page.html',
  styleUrls: ['./landing-page.css', './landing-cards.css', './landing-platforms.css'],
})
export class LandingPage {
  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);
  private readonly account = inject(AccountService);
  private readonly themes = inject(ThemeService);
  protected readonly language = inject(LanguageService);

  protected readonly root = computed(() => ['/', this.language.language()]);
  protected readonly app = computed(() => [...this.root(), APP_PAGES[0].path]);
  // Without the auth option there is no account: every way in opens the app.
  protected readonly signIn = computed(() =>
    this.account.signInPath ? [...this.root(), this.account.signInPath] : this.app(),
  );
  protected readonly signUp = computed(() =>
    this.account.signUpPath ? [...this.root(), this.account.signUpPath] : null,
  );

  // Each one: its texts in public/i18n/landing/, and its picture for each theme in public/images/landing/.
  protected readonly features = ['recipes', 'week', 'shopping', 'fridge'];
  // A theme picked by hand: a <picture> only follows the system's.
  protected readonly theme = computed(() => (this.themes.dark() ? 'dark' : 'light'));
  protected readonly legalPages = LEGAL_PAGES;
  protected readonly downloads = inject(DownloadsService);
  private readonly systems = computed(() =>
    SYSTEMS.map((system) => ({
      ...system,
      files: this.downloads.files().filter((file) => system.formats.includes(file.format)),
    })),
  );
  protected readonly playStore = DOWNLOADS.playStore;
  protected readonly ready = computed(() => this.systems().filter((each) => this.available(each)));
  protected readonly later = computed(() => this.systems().filter((each) => !this.available(each)));
  protected readonly logos = PLATFORM_LOGOS;
  protected readonly formatLogos = FORMAT_LOGOS;
  protected readonly icons = {
    chevron: IconChevronRight,
    download: IconDownload,
    web: IconWorld,
  };

  private available(system: { key: string; files: readonly unknown[] }): boolean {
    return system.files.length > 0 || (system.key === 'android' && this.playStore !== '');
  }

  // Opens upwards when the window has no room below it, as a right-click menu does.
  protected placeMenu(event: Event): void {
    const menu = event.target as HTMLDetailsElement;
    const list = menu.querySelector('.landing__menu-list');
    if (!menu.open || !list) {
      return;
    }
    menu.classList.remove('landing__menu--up');
    const trigger = menu.getBoundingClientRect();
    const below = window.innerHeight - trigger.bottom;
    const needed = list.getBoundingClientRect().height + 6;
    menu.classList.toggle('landing__menu--up', needed > below && trigger.top > below);
  }

  // A <details> stays open on a click elsewhere: the header's language menu closes, so these do too.
  protected closeMenus(event: Event): void {
    for (const menu of this.host.nativeElement.querySelectorAll('details[open]')) {
      if (!menu.contains(event.target as Node)) {
        menu.removeAttribute('open');
      }
    }
  }
}

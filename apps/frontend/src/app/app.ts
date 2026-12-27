import {
  ChangeDetectionStrategy,
  Component,
  computed,
  inject,
  ViewEncapsulation,
} from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { TranslocoPipe, translateObjectSignal } from '@jsverse/transloco';
import { APP_PAGES } from './app.pages';
import { AccountService } from './core/account/account.service';
import { bareRoute } from './core/shell/bare-route';
import { LanguageService } from './core/i18n/language.service';
import { ThemeService } from './core/theme/theme.service';
import { AccountPanel } from './shared/ui/account-panel/account-panel';
import { AppNav, NavItem } from './shared/ui/app-nav/app-nav';
import { NativeNotices } from './shared/ui/native-notices/native-notices';
import { ToastOutlet } from './shared/ui/toast/toast-outlet';
import { TopBar } from './shared/ui/top-bar/top-bar';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, TranslocoPipe, TopBar, AppNav, AccountPanel, ToastOutlet, NativeNotices],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'shell' },
  templateUrl: './app.html',
  styleUrl: './app.css',
})
export class App {
  private readonly language = inject(LanguageService);
  private readonly labels = translateObjectSignal('app.pages');

  private readonly account = inject(AccountService);

  protected readonly bare = bareRoute();
  protected readonly menus = computed(() => !this.bare() && this.account.admitted());
  protected readonly home = computed(() => ['/', this.language.language(), APP_PAGES[0].path]);
  protected readonly pages = computed<readonly NavItem[]>(() => {
    const labels = this.labels() as Record<string, string>;

    return APP_PAGES.map((page) => ({
      link: ['/', this.language.language(), page.path],
      label: labels[page.key] ?? page.key,
      icon: page.icon,
    }));
  });

  constructor() {
    // Created at start, so the theme follows the system while no page shows the setting.
    inject(ThemeService);
  }
}

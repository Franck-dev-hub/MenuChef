import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import {
  LucideAccessibility,
  LucideChevronRight,
  LucideCircleHelp,
  LucideCookie,
  LucideFileText,
  LucideIcon,
  LucideMail,
  LucideScale,
  LucideShieldCheck,
} from '@lucide/angular';
import { LanguageService } from '../../core/i18n/language.service';
import { LegalPage } from '../../core/legal/legal-pages';
import { AppVersionService } from '../../core/version/app-version.service';
import { Icon } from '../../shared/ui/icon/icon';
import { Logo } from '../../shared/ui/logo/logo';

// Help first: someone who opens About is more often stuck than reading the terms.
const GROUPS: readonly { readonly key: string; readonly pages: readonly LegalPage[] }[] = [
  { key: 'help', pages: ['faq', 'contact'] },
  { key: 'legal', pages: ['legal-notice', 'terms', 'privacy', 'cookies', 'accessibility'] },
];

@Component({
  selector: 'app-about-page',
  imports: [RouterLink, TranslocoPipe, Icon, Logo],
  providers: [provideTranslocoScope('ui', 'legal')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './about-page.html',
  styleUrl: './about-page.css',
})
export class AboutPage {
  protected readonly language = inject(LanguageService).language;
  protected readonly version = inject(AppVersionService).version;
  protected readonly groups = GROUPS;
  protected readonly chevron = LucideChevronRight;
  protected readonly icons: Record<LegalPage, LucideIcon> = {
    faq: LucideCircleHelp,
    contact: LucideMail,
    'legal-notice': LucideScale,
    terms: LucideFileText,
    privacy: LucideShieldCheck,
    cookies: LucideCookie,
    accessibility: LucideAccessibility,
  };
}

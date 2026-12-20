import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { LucideChevronRight } from '@lucide/angular';
import { LanguageService } from '../../core/i18n/language.service';
import { AppVersionService } from '../../core/version/app-version.service';
import { Icon } from '../../shared/ui/icon/icon';
import { LEGAL_PAGES } from '../../core/legal/legal-pages';

@Component({
  selector: 'app-about-page',
  imports: [RouterLink, TranslocoPipe, Icon],
  providers: [provideTranslocoScope('ui', 'legal')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<section class="about-page">
    <h1 class="about-page__title">{{ 'ui.about.title' | transloco }}</h1>
    <nav class="ledger" [attr.aria-label]="'ui.about.title' | transloco">
      @for (page of pages; track page) {
        <a class="ledger__row" [routerLink]="['/', language(), 'legal', page]">
          <span class="ledger__body">
            <!-- t(legal.legal-notice.title, legal.terms.title, legal.privacy.title, legal.cookies.title, legal.faq.title, legal.contact.title) -->
            <span class="ledger__title">{{ 'legal.' + page + '.title' | transloco }}</span>
          </span>
          <app-icon class="ledger__end" [icon]="chevron" />
        </a>
      }
    </nav>
    <p class="about-page__version">
      {{ 'ui.account.version' | transloco: { version: version() } }}
    </p>
  </section>`,
  styles: `
    .about-page {
      display: flex;
      flex-direction: column;
      gap: var(--space-4);
      max-width: 40rem;
      padding-top: var(--space-6);
    }

    .about-page__title {
      margin: 0;
      font-family: var(--display-family);
      font-stretch: var(--display-stretch);
      font-size: var(--text-display);
      line-height: 2.25rem;
      font-weight: 720;
    }

    .about-page__version {
      margin: 0;
      color: var(--muted);
      font-size: var(--text-caption);
      text-align: center;
    }
  `,
})
export class AboutPage {
  protected readonly language = inject(LanguageService).language;
  protected readonly version = inject(AppVersionService).version;
  protected readonly pages = LEGAL_PAGES;
  protected readonly chevron = LucideChevronRight;
}

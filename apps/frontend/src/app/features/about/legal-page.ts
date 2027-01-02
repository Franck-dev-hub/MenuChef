import { ChangeDetectionStrategy, Component, computed, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope, translateObjectSignal } from '@jsverse/transloco';
import { IconChevronLeft } from '@tabler/icons-angular';
import { AccountService } from '../../core/account/account.service';
import { AudienceSection } from '../../core/legal/audience-section';
import { LanguageService } from '../../core/i18n/language.service';
import { Icon } from '../../shared/ui/icon/icon';

interface LegalText {
  readonly title?: string;
  readonly updated?: string;
  readonly sections?: readonly {
    readonly heading: string;
    readonly paragraphs: readonly string[];
  }[];
}

@Component({
  selector: 'app-legal-page',
  imports: [RouterLink, TranslocoPipe, Icon, AudienceSection],
  providers: [provideTranslocoScope('ui', 'legal')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<!-- Read as objects, which the key check cannot see. -->
    <!-- t(legal.legal-notice.updated, legal.legal-notice.sections, legal.terms.updated, legal.terms.sections, legal.privacy.updated, legal.privacy.sections, legal.cookies.updated, legal.cookies.sections, legal.accessibility.updated, legal.accessibility.sections, legal.faq.sections, legal.contact.sections) -->
    <article class="legal-page">
      <a
        class="legal-page__back"
        [routerLink]="admitted() ? ['/', language(), 'about'] : ['/', language()]"
      >
        <app-icon class="legal-page__back-icon" [icon]="back" />
        {{ (admitted() ? 'ui.about.title' : 'ui.about.home') | transloco }}
      </a>
      @let legal = text();
      <h1 class="legal-page__title">{{ legal.title }}</h1>
      @if (legal.updated) {
        <p class="legal-page__updated">{{ legal.updated }}</p>
      }
      @for (section of legal.sections ?? []; track $index) {
        <h2 class="legal-page__heading">{{ section.heading }}</h2>
        @for (paragraph of section.paragraphs; track $index) {
          <p class="legal-page__text">{{ paragraph }}</p>
        }
      }
      @if (page() === 'cookies') {
        <app-audience-section />
      }
    </article>`,
  styles: `
    .legal-page {
      padding-top: var(--page-top);
    }

    .legal-page__back {
      display: inline-flex;
      align-items: center;
      gap: var(--space-1);
      min-height: var(--target-min);
      color: var(--accent);
      font-weight: 600;
      text-decoration: none;
    }

    .legal-page__back-icon {
      width: 1.125rem;
      height: 1.125rem;
    }

    .legal-page__title {
      margin: var(--space-3) 0 0;
      font-family: var(--display-family);
      font-stretch: var(--display-stretch);
      font-size: var(--text-display);
      line-height: 2.25rem;
      font-weight: 720;
    }

    .legal-page__updated {
      margin: var(--space-2) 0 0;
      color: var(--muted);
      font-size: var(--text-caption);
    }

    .legal-page__heading {
      margin: var(--space-6) 0 var(--space-2);
      font-size: var(--text-title);
      line-height: 1.75rem;
    }

    .legal-page__text {
      /* A line any longer is hard to follow. */
      max-width: 48rem;
      margin: 0 0 var(--space-3);
      color: var(--ink-soft);
      /* An email or a URL may be wider than a phone. */
      overflow-wrap: anywhere;
    }
  `,
})
export class LegalPage {
  /** From the route, checked by knownLegalPage. */
  readonly page = input.required<string>();

  protected readonly language = inject(LanguageService).language;
  protected readonly back = IconChevronLeft;
  // A visitor came from the landing's footer: About has no menus for them to leave by.
  protected readonly admitted = inject(AccountService).admitted;
  // The scope prefixes the key itself: `legal.` here would look up legal.legal.<page>.
  private readonly translation = translateObjectSignal(this.page, {}, { scope: 'legal' });
  protected readonly text = computed(() => this.translation() as LegalText);
}

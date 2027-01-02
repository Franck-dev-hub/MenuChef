import {
  ApplicationRef,
  ChangeDetectionStrategy,
  Component,
  DestroyRef,
  ElementRef,
  computed,
  effect,
  inject,
  signal,
  viewChild,
} from '@angular/core';
import { toObservable, toSignal } from '@angular/core/rxjs-interop';
import { RouterLink } from '@angular/router';
import { Translation, TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { IconAlertTriangle } from '@tabler/icons-angular';
import { switchMap } from 'rxjs';
import { LanguageService } from '../../../core/i18n/language.service';
import { LEGAL_PAGES } from '../../../core/legal/legal-pages';
import { Icon } from '../icon/icon';

// The same markers as .github/scripts/legal-placeholders.sh, which refuses them on the way to prod.
const MARKER = /\[(To complete|À compléter)/;
const FOLDED = 'legal-placeholders-folded';
// As --duration in tokens.css.
const SLIDE_MS = 200;

/** On every page while a legal text or the landing holds a placeholder: names each page to fill in. */
@Component({
  selector: 'app-placeholder-banner',
  imports: [RouterLink, TranslocoPipe, Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './placeholder-banner.html',
  styleUrl: './placeholder-banner.css',
})
export class PlaceholderBanner {
  protected readonly language = inject(LanguageService).language;
  protected readonly icons = { warning: IconAlertTriangle };
  // It folds to its icon, for this tab, and never goes: what is left stays in sight until done.
  protected readonly folded = signal(sessionStorage.getItem(FOLDED) !== null);
  protected readonly moving = signal(false);
  private readonly banner = viewChild<ElementRef<HTMLElement>>('banner');
  private readonly app = inject(ApplicationRef);

  private readonly transloco = inject(TranslocoService);
  private readonly legal = toSignal(
    toObservable(this.language).pipe(
      switchMap((language) => this.transloco.selectTranslation(`legal/${language}`)),
    ),
    { initialValue: {} as Translation },
  );
  private readonly landing = toSignal(
    toObservable(this.language).pipe(
      switchMap((language) => this.transloco.selectTranslation(`landing/${language}`)),
    ),
    { initialValue: {} as Translation },
  );
  // The landing ships with samples that say what to write: they must not go live either.
  protected readonly landingLeft = computed(() => MARKER.test(JSON.stringify(this.landing())));
  protected readonly pages = computed(() => {
    // Transloco keeps a text flat: "legal-notice.title", "legal-notice.sections".
    const legal = Object.entries(this.legal());
    const unfinished = (page: string) =>
      legal.some(
        ([key, value]) => key.startsWith(`${page}.`) && MARKER.test(JSON.stringify(value)),
      );

    return LEGAL_PAGES.filter(unfinished).map((page) => ({
      page,
      title: String(this.legal()[`${page}.title`] ?? page),
    }));
  });

  constructor() {
    // Fixed over the page's foot: the page keeps that much room, so its last button stays in reach.
    const root = document.documentElement.style;
    const observer = new ResizeObserver(([entry]) =>
      root.setProperty(
        '--placeholder-space',
        `calc(${entry.borderBoxSize[0].blockSize}px + var(--space-4))`,
      ),
    );
    effect(() => {
      const banner = this.banner()?.nativeElement;
      observer.disconnect();
      if (banner) {
        observer.observe(banner);
      } else {
        root.removeProperty('--placeholder-space');
      }
    });
    inject(DestroyRef).onDestroy(() => {
      observer.disconnect();
      root.removeProperty('--placeholder-space');
    });
  }

  protected toggle(): void {
    const folded = !this.folded();
    if (folded) {
      sessionStorage.setItem(FOLDED, '1');
    } else {
      sessionStorage.removeItem(FOLDED);
    }
    const banner = this.banner()?.nativeElement;
    const from = banner?.getBoundingClientRect();
    this.folded.set(folded);
    if (!banner || !from || matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return;
    }
    // The real box resizes from one state to the other: its button rides the edge, nothing doubles.
    this.moving.set(true);
    this.app.tick();
    const to = banner.getBoundingClientRect();
    const size = (rect: DOMRect) => ({ width: `${rect.width}px`, height: `${rect.height}px` });
    const done = () => this.moving.set(false);
    banner
      .animate([size(from), size(to)], { duration: SLIDE_MS, easing: 'ease' })
      .finished.then(done, done);
  }
}

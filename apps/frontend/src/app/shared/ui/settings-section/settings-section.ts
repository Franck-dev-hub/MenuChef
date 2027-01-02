import {
  ChangeDetectionStrategy,
  Component,
  DestroyRef,
  ElementRef,
  afterNextRender,
  booleanAttribute,
  inject,
  input,
  linkedSignal,
  signal,
  ViewEncapsulation,
} from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router } from '@angular/router';
import { IconChevronDown, TablerIcon } from '@tabler/icons-angular';
import { filter } from 'rxjs';
import { Icon } from '../icon/icon';
import { ListedSection, SettingsSections } from './settings-sections';

let nextId = 0;
const FLASH_MS = 1400;

// One fold of the settings page: options project theirs too, so its row classes are global.
@Component({
  selector: 'app-settings-section',
  imports: [Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'settings-section-host', '[attr.id]': 'anchor() || null' },
  templateUrl: './settings-section.html',
  styleUrl: './settings-section.css',
})
export class SettingsSection {
  readonly heading = input.required<string>();
  readonly icon = input<TablerIcon>();
  // Open by default: a folded row is out of reach of find-in-page and one step further for a screen reader.
  readonly open = input(true, { transform: booleanAttribute });
  /** The URL fragment that opens this section, scrolls to it and flashes its edge. */
  readonly anchor = input<string>();
  /** danger: what cannot be undone, edged in red as GitHub's danger zone. Pair it with open="false". */
  readonly tone = input<'default' | 'danger'>('default');

  protected readonly expanded = linkedSignal(() => this.open());
  protected readonly flashing = signal(false);
  protected readonly panelId = `settings-section-${nextId++}`;
  protected readonly chevron = IconChevronDown;
  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);
  private readonly router = inject(Router);
  private timer?: ReturnType<typeof setTimeout>;
  private frame = 0;

  constructor() {
    // A section loaded after the navigation still answers its fragment, and so does a click on the same URL.
    afterNextRender(() => this.answer());
    this.list();
    this.router.events
      .pipe(
        filter((event) => event instanceof NavigationEnd),
        takeUntilDestroyed(),
      )
      .subscribe(() => this.answer());
    inject(DestroyRef).onDestroy(() => this.stopFlash());
  }

  protected toggle(): void {
    this.expanded.update((expanded) => !expanded);
  }

  // Once in the page, so the menu can follow its order.
  private list(): void {
    const sections = inject(SettingsSections, { optional: true });
    if (sections === null) {
      return;
    }
    const { heading, anchor } = this;
    const listed: ListedSection = { heading, anchor, element: this.host.nativeElement };
    afterNextRender(() => sections.add(listed));
    inject(DestroyRef).onDestroy(() => sections.remove(listed));
  }

  private answer(): void {
    const anchor = this.anchor();
    const url = this.router.parseUrl(this.router.url);
    if (!anchor || url.fragment !== anchor) {
      // Another section answers: two edges must not flash at once.
      if (url.fragment) {
        this.stopFlash();
      }

      return;
    }
    // Answered once: a later navigation, such as a change of language, keeps the URL and would flash again.
    url.fragment = null;
    void this.router.navigateByUrl(url, { replaceUrl: true });
    this.expanded.set(true);
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    this.host.nativeElement.scrollIntoView({ block: 'start', behavior: still ? 'auto' : 'smooth' });
    // Off then on: a second click must replay the flash.
    this.stopFlash();
    this.frame = requestAnimationFrame(() => {
      this.flashing.set(true);
      this.timer = setTimeout(() => this.flashing.set(false), FLASH_MS);
    });
  }

  private stopFlash(): void {
    cancelAnimationFrame(this.frame);
    clearTimeout(this.timer);
    this.flashing.set(false);
  }
}

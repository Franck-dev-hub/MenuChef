import {
  ChangeDetectionStrategy,
  Component,
  DestroyRef,
  ElementRef,
  afterRenderEffect,
  inject,
  input,
  output,
  signal,
  untracked,
  viewChild,
  ViewEncapsulation,
} from '@angular/core';
import { RouterLink, RouterLinkActive } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { TablerIcon } from '@tabler/icons-angular';
import { AccountButton } from '../account-button/account-button';
import { Icon } from '../icon/icon';
import { Logo } from '../logo/logo';
import { stretch } from '../marker/stretch';

interface Marker {
  readonly left: number;
  readonly centreX: number;
  readonly centreY: number;
}

export interface NavItem {
  readonly link: readonly string[];
  readonly label: string;
  readonly icon: TablerIcon;
  readonly exact?: boolean;
}

// Same slug token as the theme and language keys.
export const NAV_COLLAPSED_KEY = 'menuchef.nav-collapsed';

@Component({
  selector: 'app-nav',
  imports: [RouterLink, RouterLinkActive, TranslocoPipe, Icon, Logo, AccountButton],
  viewProviders: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: {
    class: 'app-nav',
    '[class.app-nav--collapsed]': 'collapsed()',
    '[class.app-nav--few]': 'items().length < 3',
  },
  templateUrl: './app-nav.html',
  styleUrl: './app-nav.css',
})
export class AppNav {
  /** Three or five items: the bar keeps the main page in its middle. Under three, phones get no bar. */
  readonly items = input.required<readonly NavItem[]>();
  readonly name = input.required<string>();
  readonly label = input.required<string>();
  readonly account = output<HTMLElement>();

  protected readonly collapsed = signal(readCollapsed());
  protected readonly marker = signal<Marker | null>(null);
  /** Off for the first placement, so the marker appears in place instead of sliding in. */
  protected readonly gliding = signal(false);
  private readonly bar = viewChild.required<ElementRef<HTMLElement>>('bar');
  private current: HTMLElement | null = null;
  private last: HTMLElement | null = null;

  constructor() {
    // The bar's width changes with the window: the marker follows its item.
    const observer = new ResizeObserver(() => this.place(this.current));
    observer.observe(inject(ElementRef<HTMLElement>).nativeElement);
    inject(DestroyRef).onDestroy(() => observer.disconnect());
    // An app may order its items by width: once moved, the marker must find its item again.
    afterRenderEffect(() => {
      this.items();
      untracked(() => this.place(this.current));
    });
  }

  protected onActive(active: boolean, item: HTMLElement): void {
    if (active) {
      this.place(item);
    } else if (item === this.current) {
      this.place(null);
    }
  }

  private place(item: HTMLElement | null): void {
    this.current = item;
    this.marker.set(
      item
        ? {
            left: item.offsetLeft,
            centreX: item.offsetLeft + item.offsetWidth / 2,
            centreY: item.offsetTop + item.offsetHeight / 2,
          }
        : null,
    );
    if (item && !this.gliding()) {
      requestAnimationFrame(() => this.gliding.set(true));
    } else if (item && item !== this.last) {
      stretch(this.bar().nativeElement);
    }
    this.last = item ?? this.last;
  }

  protected toggle(): void {
    const collapsed = !this.collapsed();
    this.collapsed.set(collapsed);
    try {
      localStorage.setItem(NAV_COLLAPSED_KEY, collapsed ? '1' : '0');
    } catch {
      // Private mode: the menu still folds, only for this visit.
    }
  }
}

function readCollapsed(): boolean {
  try {
    return localStorage.getItem(NAV_COLLAPSED_KEY) === '1';
  } catch {
    return false;
  }
}

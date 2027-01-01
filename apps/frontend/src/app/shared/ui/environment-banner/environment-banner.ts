import { NgComponentOutlet } from '@angular/common';
import {
  ChangeDetectionStrategy,
  Component,
  ElementRef,
  Type,
  computed,
  inject,
  signal,
} from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { AppVersionService } from '../../../core/version/app-version.service';
import { EnvironmentChevron } from './environment-chevron';

const OPEN = 'environment-banner-open';

/** A strip down the left of every page outside prod, so a test copy is never taken for the real one. Its corner opens the toolbar. */
@Component({
  selector: 'app-environment-banner',
  imports: [NgComponentOutlet, TranslocoPipe, EnvironmentChevron],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { '(document:keydown.escape)': 'escape()' },
  templateUrl: './environment-banner.html',
  styleUrl: './environment-banner.css',
})
export class EnvironmentBanner {
  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);
  private readonly environment = inject(AppVersionService).environment;
  // For this tab only: it survives a reload, not a new tab.
  protected readonly open = signal(sessionStorage.getItem(OPEN) !== null);
  protected readonly toolbar = signal<Type<unknown> | null>(null);

  protected readonly shown = computed(() => {
    const environment = this.environment();

    return environment === 'prod' ? null : environment;
  });

  constructor() {
    if (this.open()) {
      void this.load();
    }
  }

  protected toggle(open: boolean): void {
    this.open.set(open);
    if (open) {
      sessionStorage.setItem(OPEN, '1');
      void this.load();
    } else {
      sessionStorage.removeItem(OPEN);
    }
  }

  // An open menu closes first, then the bar.
  protected escape(): void {
    const menu = this.host.nativeElement.querySelector<HTMLDetailsElement>('details[open]');
    if (menu) {
      menu.open = false;
      menu.querySelector('summary')?.focus();
    } else if (this.open()) {
      this.toggle(false);
    }
  }

  private async load(): Promise<void> {
    this.toolbar.set((await import('./environment-toolbar')).EnvironmentToolbar);
  }
}

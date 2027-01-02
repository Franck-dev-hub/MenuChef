import {
  booleanAttribute,
  ChangeDetectionStrategy,
  Component,
  input,
  ViewEncapsulation,
} from '@angular/core';
import { TablerIcon } from '@tabler/icons-angular';
import { Icon } from '../icon/icon';

// A screen with nothing else to show: coming soon, an error, maintenance. Actions go in the content.
@Component({
  selector: 'app-status-page',
  imports: [Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'status-page', '[class.status-page--page]': 'page()' },
  template: `@if (code(); as code) {
      <p class="status-page__code">{{ code }}</p>
    } @else if (icon(); as icon) {
      @if (glyph()) {
        <app-icon class="status-page__glyph" [icon]="icon" />
      } @else {
        <span class="status-page__tile"><app-icon class="status-page__icon" [icon]="icon" /></span>
      }
    }
    @if (page()) {
      <h1 class="status-page__heading">{{ heading() }}</h1>
    } @else {
      <h2 class="status-page__heading">{{ heading() }}</h2>
    }
    @if (text(); as text) {
      <p class="status-page__text">{{ text }}</p>
    }
    <div class="status-page__actions"><ng-content /></div>`,
  styles: `
    .status-page {
      display: flex;
      flex: 1;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: var(--space-3);
      min-height: 60dvh;
      padding: var(--space-8) var(--space-4);
      text-align: center;
    }

    /* Alone on the page: centred in the window rather than near the top. */
    .status-page--page {
      min-height: 80dvh;
    }

    .status-page__tile {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 72px;
      height: 72px;
      margin-bottom: var(--space-1);
      border-radius: 22px;
      background: var(--tile-lone);
      color: var(--muted);
    }

    .status-page__icon {
      width: 2.25rem;
      height: 2.25rem;
    }

    /* The code is what a user quotes to support: it leads, in the display face. */
    .status-page__code {
      margin: 0;
      color: var(--accent);
      font-family: var(--display-family);
      font-stretch: var(--display-stretch);
      font-size: 4.5rem;
      line-height: 1;
      font-weight: 800;
      font-variant-numeric: tabular-nums;
    }

    .status-page__glyph {
      width: 4.5rem;
      height: 4.5rem;
      margin-bottom: var(--space-2);
      color: var(--accent);
    }

    .status-page__heading {
      margin: 0;
      font-size: var(--text-title);
      line-height: 1.75rem;
      font-weight: 700;
    }

    .status-page__text {
      max-width: 28rem;
      margin: 0;
      color: var(--ink-soft);
    }

    .status-page__actions {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: var(--space-3);
      margin-top: var(--space-3);
    }

    .status-page__actions:empty {
      display: none;
    }
  `,
})
export class StatusPage {
  /** Shown when there is no code, in a tile unless glyph is set. */
  readonly icon = input<TablerIcon>();
  readonly heading = input.required<string>();
  readonly text = input<string>();
  readonly code = input<string | number>();
  /** The whole page, as for an error: its heading is then the h1. */
  readonly page = input(false, { transform: booleanAttribute });
  /** The icon large and bare, as a sign, rather than on a tile. */
  readonly glyph = input(false, { transform: booleanAttribute });
}

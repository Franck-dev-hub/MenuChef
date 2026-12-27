import { ChangeDetectionStrategy, Component, ViewEncapsulation, input } from '@angular/core';

/** A tab's page: its title, its actions beside it, then the content. */
@Component({
  selector: 'app-screen',
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'screen' },
  template: `<header class="screen__header">
      <h1 class="screen__title">{{ heading() }}</h1>
      <div class="screen__actions"><ng-content select="[screenActions]" /></div>
    </header>
    @if (lead()) {
      <p class="screen__lead">{{ lead() }}</p>
    }
    <ng-content />`,
  styles: `
    .screen {
      display: flex;
      flex-direction: column;
      gap: var(--space-4);
      padding-block: var(--space-6) var(--space-8);
    }

    .screen__header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: var(--space-3);
    }

    .screen__title {
      flex: 1;
      margin: 0;
      font-family: var(--display-family);
      font-stretch: var(--display-stretch);
      font-size: var(--text-display);
      line-height: 2.25rem;
      font-weight: 720;
    }

    .screen__actions {
      display: flex;
      flex-wrap: wrap;
      gap: var(--space-2);
    }

    .screen__actions:empty {
      display: none;
    }

    .screen__lead {
      margin: 0;
      color: var(--ink-soft);
    }
  `,
})
export class Screen {
  readonly heading = input.required<string>();
  readonly lead = input<string>();
}

import { ChangeDetectionStrategy, Component, input } from '@angular/core';

let nextId = 0;

@Component({
  selector: 'app-styleguide-section',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<section class="section" [attr.aria-labelledby]="headingId">
    <h2 class="section__heading" [id]="headingId">{{ heading() }}</h2>
    <ng-content />
  </section>`,
  styles: `
    .section {
      display: flex;
      flex-direction: column;
      gap: var(--space-4);
    }

    .section__heading {
      margin: 0;
      padding-block-end: var(--space-2);
      border-block-end: 1px solid var(--line);
      font-size: var(--text-title);
    }
  `,
})
export class StyleguideSection {
  readonly heading = input.required<string>();

  protected readonly headingId = `styleguide-section-${nextId++}`;
}

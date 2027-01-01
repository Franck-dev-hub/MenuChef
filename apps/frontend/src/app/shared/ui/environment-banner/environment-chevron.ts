import { ChangeDetectionStrategy, Component, input } from '@angular/core';

/** A chevron whose tip alone travels: mirrored across the line of its two ends, which therefore stay still. */
@Component({
  selector: 'app-environment-chevron',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<svg class="environment-chevron" viewBox="0 0 24 24" aria-hidden="true">
    <path
      class="environment-chevron__line"
      [class.environment-chevron__line--up]="up()"
      d="M6 12l6 6l6 -6"
    />
  </svg>`,
  styles: `
    :host {
      display: inline-flex;
    }

    .environment-chevron {
      width: 100%;
      height: 100%;
    }

    .environment-chevron__line {
      fill: none;
      stroke: currentColor;
      stroke-width: 1.5px;
      stroke-linecap: round;
      stroke-linejoin: round;
      /* The line keeps its thickness while it flattens. */
      vector-effect: non-scaling-stroke;
      transform-origin: 12px 12px;
      transition: transform var(--duration) ease;
    }

    .environment-chevron__line--up {
      transform: scaleY(-1);
    }

    @media (prefers-reduced-motion: reduce) {
      .environment-chevron__line {
        transition: none;
      }
    }
  `,
})
export class EnvironmentChevron {
  readonly up = input.required<boolean>();
}

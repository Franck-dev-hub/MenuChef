import {
  ChangeDetectionStrategy,
  Component,
  computed,
  input,
  model,
  ViewEncapsulation,
} from '@angular/core';

export interface SegmentOption {
  readonly value: string;
  readonly label: string;
  /** The language of the label, when it is not the page's. */
  readonly lang?: string;
}

// A group of pressed buttons, not tabs: tabs would need arrow keys and a roving tabindex (RGAA 7.1).
@Component({
  selector: 'app-segments',
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'segments-host' },
  templateUrl: './segments.html',
  styleUrl: './segments.css',
})
export class Segments {
  readonly options = input.required<readonly SegmentOption[]>();
  readonly label = input.required<string>();
  readonly value = model.required<string>();

  protected readonly index = computed(() =>
    Math.max(
      0,
      this.options().findIndex((option) => option.value === this.value()),
    ),
  );
}

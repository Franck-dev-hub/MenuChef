import {
  ChangeDetectionStrategy,
  Component,
  DestroyRef,
  ElementRef,
  afterRenderEffect,
  inject,
  input,
  signal,
  untracked,
  viewChild,
  viewChildren,
} from '@angular/core';
import { RouterLink } from '@angular/router';
import { stretch } from '../../../shared/ui/marker/stretch';
import {
  ListedSection,
  SettingsSections,
} from '../../../shared/ui/settings-section/settings-sections';

const INSET = 8;

// The sections of the settings page, with a marker on the one being read.
@Component({
  selector: 'app-settings-menu',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: {
    '(window:scroll)': 'sections.follow()',
    '(window:wheel)': 'sections.release()',
    '(window:touchmove)': 'sections.release()',
    '(window:keydown)': 'sections.release()',
    '(window:pointerdown)': 'sections.release()',
  },
  templateUrl: './settings-menu.html',
  styleUrl: './settings-menu.css',
})
export class SettingsMenu {
  readonly label = input.required<string>();

  protected readonly sections = inject(SettingsSections);
  protected readonly marker = signal<{ top: number; height: number } | null>(null);
  /** Off for the first placement, so the marker appears in place instead of sliding in. */
  protected readonly gliding = signal(false);
  private readonly bar = viewChild.required<ElementRef<HTMLElement>>('bar');
  private readonly links = viewChildren<ElementRef<HTMLElement>>('link');
  private last: ListedSection | null = null;

  constructor() {
    // Hidden on a narrow window, where nothing can be measured: placed again once shown.
    const observer = new ResizeObserver(() => this.place());
    observer.observe(inject<ElementRef<HTMLElement>>(ElementRef).nativeElement);
    inject(DestroyRef).onDestroy(() => observer.disconnect());
    afterRenderEffect(() => {
      this.sections.current();
      this.links();
      untracked(() => this.place());
    });
  }

  private place(): void {
    const current = this.sections.current();
    const index = this.sections.reachable().findIndex((section) => section === current);
    const link = this.links().at(index)?.nativeElement;
    if (index < 0 || !link?.offsetHeight) {
      this.marker.set(null);

      return;
    }
    this.marker.set({ top: link.offsetTop + INSET, height: link.offsetHeight - 2 * INSET });
    if (!this.gliding()) {
      requestAnimationFrame(() => this.gliding.set(true));
    } else if (current !== this.last) {
      stretch(this.bar().nativeElement);
    }
    this.last = current;
  }
}

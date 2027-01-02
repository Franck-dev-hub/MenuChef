import { DOCUMENT, Injectable, Signal, computed, inject, signal } from '@angular/core';

export interface ListedSection {
  readonly heading: Signal<string>;
  readonly anchor: Signal<string | undefined>;
  readonly element: HTMLElement;
}

// The sections on the settings page, for its menu. Options and the app load theirs at their own pace.
@Injectable()
export class SettingsSections {
  private readonly listed = signal<readonly ListedSection[]>([]);
  readonly reachable = computed(() => this.listed().filter((section) => section.anchor()));
  private readonly document = inject(DOCUMENT);
  private readonly picked = signal<ListedSection | null>(null);
  private readonly seen = signal<ListedSection | null>(null);
  /** The section being read, or the one just picked in the menu. */
  readonly current = computed(() => this.picked() ?? this.seen() ?? this.reachable().at(0) ?? null);

  // The last sections may be too short to reach the top: a click names them until the reader scrolls.
  pick(section: ListedSection): void {
    this.picked.set(section);
  }

  release(): void {
    this.picked.set(null);
  }

  // The reading line goes down the window as the page scrolls, so the last section gets its turn too.
  follow(): void {
    const { scrollTop, scrollHeight, clientHeight } = this.document.documentElement;
    const line = (scrollTop / Math.max(1, scrollHeight - clientHeight)) * clientHeight;
    const passed = this.reachable().filter(
      ({ element }) => element.getBoundingClientRect().top <= line,
    );
    this.seen.set(passed.at(-1) ?? null);
  }

  add(section: ListedSection): void {
    this.listed.update((sections) => [...sections, section].sort(inPageOrder));
  }

  remove(section: ListedSection): void {
    this.listed.update((sections) => sections.filter((each) => each !== section));
    this.picked.update((picked) => (picked === section ? null : picked));
    this.seen.update((seen) => (seen === section ? null : seen));
  }
}

function inPageOrder(a: ListedSection, b: ListedSection): number {
  return a.element.compareDocumentPosition(b.element) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
}

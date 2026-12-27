import { Injectable, Signal, computed, signal } from '@angular/core';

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

  add(section: ListedSection): void {
    this.listed.update((sections) => [...sections, section].sort(inPageOrder));
  }

  remove(section: ListedSection): void {
    this.listed.update((sections) => sections.filter((each) => each !== section));
  }
}

function inPageOrder(a: ListedSection, b: ListedSection): number {
  return a.element.compareDocumentPosition(b.element) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
}

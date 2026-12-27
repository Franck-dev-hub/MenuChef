import {
  ChangeDetectionStrategy,
  Component,
  ElementRef,
  computed,
  inject,
  input,
  output,
  signal,
  ViewEncapsulation,
} from '@angular/core';
import { LucideCheck, LucideChevronDown, LucideGlobe } from '@lucide/angular';
import { Icon } from '../icon/icon';

export interface LanguageChoice {
  readonly value: string;
  /** In its own words, such as "Français". */
  readonly label: string;
}

// A drop-down rather than a toggle: it keeps working when a project adds a third language.
@Component({
  selector: 'app-language-menu',
  imports: [Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: {
    class: 'language-menu',
    '(document:click)': 'closeOutside($event)',
    '(document:keydown.escape)': 'open.set(false)',
  },
  template: `<button
      class="language-menu__trigger"
      type="button"
      [attr.aria-expanded]="open()"
      aria-controls="language-menu-list"
      (click)="open.set(!open())"
    >
      <app-icon class="language-menu__icon" [icon]="globe" />
      <!-- The visible code stays in the name: WCAG 2.5.3. -->
      <span class="visually-hidden">{{ label() }}</span>
      <span class="language-menu__code">{{ code() }}</span>
      <app-icon class="language-menu__chevron" [icon]="chevron" />
    </button>
    @if (open()) {
      <ul class="language-menu__list" id="language-menu-list" [attr.aria-label]="label()">
        @for (choice of languages(); track choice.value) {
          <li class="language-menu__entry">
            <button
              class="language-menu__choice"
              type="button"
              [attr.lang]="choice.value"
              [attr.aria-current]="choice.value === value() ? 'true' : null"
              (click)="pick(choice.value)"
            >
              {{ choice.label }}
              @if (choice.value === value()) {
                <app-icon class="language-menu__check" [icon]="check" />
              }
            </button>
          </li>
        }
      </ul>
    }`,
  styles: `
    .language-menu {
      position: relative;
      display: inline-flex;
    }

    .language-menu__trigger {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      min-height: var(--target-min);
      padding: 0 var(--space-2);
      border: 0;
      border-radius: var(--radius-pill);
      background: transparent;
      color: var(--ink-soft);
      font: inherit;
      font-size: var(--text-caption);
      font-weight: 700;
      letter-spacing: 0.04em;
      cursor: pointer;
    }

    .language-menu__icon {
      width: 1.125rem;
      height: 1.125rem;
    }

    .language-menu__chevron {
      width: 0.875rem;
      height: 0.875rem;
    }

    .language-menu__list {
      position: absolute;
      top: calc(100% + 6px);
      right: 0;
      z-index: 5;
      min-width: 11rem;
      margin: 0;
      padding: 6px;
      border-radius: var(--radius-panel);
      background: var(--raised);
      box-shadow:
        0 0 0 1px var(--line-soft),
        var(--shadow-overlay);
      list-style: none;
    }

    .language-menu__choice {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: var(--space-3);
      width: 100%;
      min-height: var(--target-min);
      padding: 0 var(--space-3);
      border: 0;
      border-radius: var(--radius-inner);
      background: transparent;
      color: var(--ink);
      font: inherit;
      text-align: left;
      cursor: pointer;
    }

    .language-menu__check {
      width: 1.125rem;
      height: 1.125rem;
      color: var(--accent);
    }

    @media (hover: hover) {
      .language-menu__trigger:hover,
      .language-menu__choice:hover {
        box-shadow: inset 0 0 0 1px var(--hover-edge);
        color: var(--ink);
      }
    }
  `,
})
export class LanguageMenu {
  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);

  readonly languages = input.required<readonly LanguageChoice[]>();
  readonly value = input.required<string>();
  /** The name of the control, such as "Langue". */
  readonly label = input.required<string>();
  readonly valueChange = output<string>();

  protected readonly open = signal(false);
  protected readonly code = computed(() => this.value().split('-')[0].toUpperCase());
  protected readonly globe = LucideGlobe;
  protected readonly chevron = LucideChevronDown;
  protected readonly check = LucideCheck;

  protected pick(value: string): void {
    this.open.set(false);
    if (value !== this.value()) {
      this.valueChange.emit(value);
    }
  }

  protected closeOutside(event: Event): void {
    if (!this.host.nativeElement.contains(event.target as Node)) {
      this.open.set(false);
    }
  }
}

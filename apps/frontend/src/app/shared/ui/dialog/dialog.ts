import {
  ChangeDetectionStrategy,
  Component,
  DOCUMENT,
  ElementRef,
  booleanAttribute,
  effect,
  inject,
  input,
  model,
  viewChild,
} from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';

let nextId = 0;

@Component({
  selector: 'app-dialog',
  imports: [TranslocoPipe],
  // View-only: as a provider it would turn the parent's pipes on this element, such as heading, to ui.
  viewProviders: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './dialog.html',
  styleUrl: './dialog.css',
  host: { '(pointerdown)': 'pointerDown($event)', '(click)': 'clicked($event)' },
})
export class Dialog {
  readonly heading = input.required<string>();
  /** Off when the actions already hold a way to close: two ways to close confuse. */
  readonly closeButton = input(true, { transform: booleanAttribute });
  /** Off for a question the app cannot go on without: neither Escape nor the backdrop closes it. */
  readonly dismissible = input(true, { transform: booleanAttribute });
  readonly open = model(false);

  protected readonly headingId = `dialog-${nextId++}-heading`;
  private readonly dialog = viewChild.required<ElementRef<HTMLDialogElement>>('dialog');
  private readonly document = inject(DOCUMENT);
  private returnFocus: Element | null = null;
  private pressedOnBackdrop = false;

  constructor() {
    effect(() => {
      const dialog = this.dialog().nativeElement;
      if (this.open() && !dialog.open) {
        this.returnFocus = this.document.activeElement;
        dialog.showModal();
      } else if (!this.open() && dialog.open) {
        dialog.close();
      }
    });
  }

  close(): void {
    this.open.set(false);
  }

  protected cancel(event: Event): void {
    if (!this.dismissible()) {
      event.preventDefault();
    }
  }

  // Escape closes a modal <dialog> natively: this keeps the model and the focus in step.
  protected closed(): void {
    // Chromium lets a second Escape in a row close it anyway.
    if (!this.dismissible() && this.open()) {
      this.dialog().nativeElement.showModal();

      return;
    }
    this.open.set(false);
    if (this.returnFocus instanceof HTMLElement && this.returnFocus.isConnected) {
      this.returnFocus.focus();
    }
    this.returnFocus = null;
  }

  // Only the backdrop targets the <dialog> itself, and a drag from the panel out must not close it.
  protected pointerDown(event: Event): void {
    this.pressedOnBackdrop = event.target === this.dialog().nativeElement;
  }

  protected clicked(event: Event): void {
    if (
      this.dismissible() &&
      this.pressedOnBackdrop &&
      event.target === this.dialog().nativeElement
    ) {
      this.close();
    }
    this.pressedOnBackdrop = false;
  }
}

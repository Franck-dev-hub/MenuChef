import { Injectable, signal } from '@angular/core';

export type ToastTone = 'info' | 'success' | 'warning' | 'danger';

export interface ToastAction {
  readonly label: string;
  readonly run: () => void;
}

export interface Toast {
  readonly id: number;
  readonly message: string;
  readonly tone: ToastTone;
  readonly action?: ToastAction;
}

export interface ToastOptions {
  readonly tone?: ToastTone;
  /** Milliseconds before it goes, 0 to keep it until dismissed. */
  readonly duration?: number;
  /** One button beside the message, such as an undo: it closes the toast too. */
  readonly action?: ToastAction;
}

export const TOAST_DURATION = 5000;

@Injectable({ providedIn: 'root' })
export class ToastService {
  private readonly list = signal<readonly Toast[]>([]);
  private readonly timers = new Map<number, ReturnType<typeof setTimeout>>();
  private nextId = 0;

  readonly toasts = this.list.asReadonly();

  show(
    message: string,
    { tone = 'info', duration = TOAST_DURATION, action }: ToastOptions = {},
  ): number {
    const id = this.nextId++;
    this.list.update((toasts) => [...toasts, { id, message, tone, action }]);
    if (duration > 0) {
      this.timers.set(
        id,
        setTimeout(() => this.dismiss(id), duration),
      );
    }

    return id;
  }

  dismiss(id: number): void {
    clearTimeout(this.timers.get(id));
    this.timers.delete(id);
    this.list.update((toasts) => toasts.filter((toast) => toast.id !== id));
  }
}

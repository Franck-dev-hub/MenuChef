import { DOCUMENT, Injectable, inject, signal } from '@angular/core';
import '../platform/native-shell';

/** A newer version of the native app, downloaded in the background and ready to install. */
@Injectable({ providedIn: 'root' })
export class NativeUpdatesService {
  private readonly shell = inject(DOCUMENT).defaultView?.nativeShell;

  readonly platform = this.shell?.platform;
  readonly downloadOnly = this.shell?.updates?.downloadOnly ?? false;
  readonly ready = signal<string | null>(null);

  constructor() {
    this.shell?.updates?.onReady((version) => this.ready.set(version));
  }

  install(): Promise<void> {
    return this.shell?.updates?.install() ?? Promise.resolve();
  }

  later(): void {
    this.ready.set(null);
  }
}

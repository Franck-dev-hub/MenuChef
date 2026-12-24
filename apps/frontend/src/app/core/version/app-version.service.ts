import { DOCUMENT, Injectable, computed, inject, signal } from '@angular/core';
import '../platform/native-shell';

// Read at start, not built in: prod reuses the rc's image, and nginx serves the deployed tag.
// A native build knows its own version: it embeds the web build and has no /version.json.
@Injectable({ providedIn: 'root' })
export class AppVersionService {
  private readonly shell = inject(DOCUMENT).defaultView?.nativeShell;

  readonly version = signal(this.shell?.version ?? 'dev');
  readonly major = computed(() => this.version().split('.')[0]);

  constructor() {
    if (!this.shell) {
      void this.load();
    }
  }

  // The dev server has no /version.json: any failure keeps `dev`.
  private async load(): Promise<void> {
    try {
      const response = await fetch('/version.json', { cache: 'no-store' });
      if (!response.ok) {
        return;
      }
      const body: unknown = await response.json();
      if (isVersion(body)) {
        this.version.set(body.version);
      }
    } catch {
      // Keeps `dev`.
    }
  }
}

function isVersion(body: unknown): body is { version: string } {
  return (
    typeof body === 'object' &&
    body !== null &&
    'version' in body &&
    typeof body.version === 'string' &&
    body.version !== ''
  );
}

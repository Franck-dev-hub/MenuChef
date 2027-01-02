import { DOCUMENT, Injectable, inject, signal } from '@angular/core';

export interface DevTools {
  readonly branch: string | null;
  readonly commit: string | null;
  readonly links: readonly {
    readonly label: string;
    readonly path: string;
    readonly icon: string;
  }[];
  /** The dev accounts to open in one click, empty without the auth option. */
  readonly accounts: readonly { readonly username: string; readonly admin: boolean }[];
}

/** What the dev API knows of the checkout it serves and of the tools beside it. */
@Injectable({ providedIn: 'root' })
export class DevToolsService {
  readonly tools = signal<DevTools | null>(null);
  private readonly document = inject(DOCUMENT);

  constructor() {
    // Back from the terminal or the IDE: the branch may have changed.
    this.document.defaultView?.addEventListener('focus', () => void this.load());
  }

  // Not HttpClient: a failure here must not show as the app's last failed call.
  async load(): Promise<void> {
    try {
      const response = await fetch('/api/_dev/tools', { cache: 'no-store' });
      this.tools.set(response.ok ? ((await response.json()) as DevTools) : null);
    } catch {
      this.tools.set(null);
    }
  }

  /** Null for a visitor. False when the API refused. */
  async signInAs(username: string | null): Promise<boolean> {
    try {
      const response = await fetch('/api/_dev/account', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ username }),
      });
      if (response.ok) {
        // A fresh start: nothing of the former account stays in memory, and the guards choose the page.
        this.document.location.reload();
      }

      return response.ok;
    } catch {
      return false;
    }
  }
}

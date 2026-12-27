import { DOCUMENT, Injectable, inject, signal } from '@angular/core';
import './native-shell';

const API_PATHS = ['/api/', '/health'];

/** The bearer token of a native build, which cannot carry the session cookie of the web. */
@Injectable({ providedIn: 'root' })
export class NativeSession {
  private readonly shell = inject(DOCUMENT).defaultView?.nativeShell ?? null;
  private readonly token = signal<string | null>(null);

  readonly native = this.shell !== null;
  readonly bearer = this.token.asReadonly();

  async restore(): Promise<void> {
    this.token.set((await this.shell?.readToken()) ?? null);
  }

  async save(token: string | null): Promise<void> {
    this.token.set(token);
    await this.shell?.saveToken(token);
  }

  /** The URL a request of the web app goes to, unchanged on the web. */
  apiUrl(url: string): string {
    return this.shell && API_PATHS.some((path) => url.startsWith(path))
      ? this.shell.apiOrigin.replace(/\/$/, '') + url
      : url;
  }
}

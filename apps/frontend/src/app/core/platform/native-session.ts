import { DOCUMENT, Injectable, inject, signal } from '@angular/core';
import './native-shell';

const API_PATHS = ['/api/', '/health'];

/** The bearer token of a native build, which cannot carry the session cookie of the web. */
@Injectable({ providedIn: 'root' })
export class NativeSession {
  private readonly shell = inject(DOCUMENT).defaultView?.nativeShell ?? null;
  private readonly token = signal<string | null>(null);
  private readonly entryLogin = signal<string | null>(null);
  private readonly asked = signal<'first' | 'refused' | null>(null);
  private answered: Promise<void> | null = null;
  private answer: () => void = () => undefined;

  readonly native = this.shell !== null;
  readonly bearer = this.token.asReadonly();
  /** The entry login of the preprod: absent until the preprod refuses a call, so always in prod. */
  readonly entry = this.entryLogin.asReadonly();
  /** Why the entry login is asked: none yet, or the kept one was refused. */
  readonly asking = this.asked.asReadonly();

  async restore(): Promise<void> {
    const [token, entry] = await Promise.all([this.shell?.readToken(), this.shell?.readEntry()]);
    this.token.set(token ?? null);
    this.entryLogin.set(entry ?? null);
  }

  async save(token: string | null): Promise<void> {
    this.token.set(token);
    await this.shell?.saveToken(token);
  }

  /** Forgets the refused entry login and asks for one: calls refused together share the question. */
  askEntry(): Promise<void> {
    if (this.answered === null) {
      this.asked.set(this.entryLogin() === null ? 'first' : 'refused');
      this.entryLogin.set(null);
      void this.shell?.saveEntry(null);
      this.answered = new Promise((resolve) => (this.answer = resolve));
    }

    return this.answered;
  }

  async saveEntry(user: string, password: string): Promise<void> {
    // UTF-8, as a browser sends a basic auth: btoa alone refuses any character past Latin-1.
    const bytes = new TextEncoder().encode(`${user}:${password}`);
    const entry = btoa(String.fromCharCode(...bytes));
    this.entryLogin.set(entry);
    await this.shell?.saveEntry(entry);
    this.asked.set(null);
    this.answered = null;
    this.answer();
  }

  /** The URL a request of the web app goes to, unchanged on the web. */
  apiUrl(url: string): string {
    return this.shell && API_PATHS.some((path) => url.startsWith(path))
      ? this.shell.apiOrigin.replace(/\/$/, '') + url
      : url;
  }
}

import { DOCUMENT, Injectable, computed, inject, isDevMode, signal } from '@angular/core';
import '../platform/native-shell';

// Read at start, not built in: prod reuses the rc's image, and nginx serves the deployed tag.
// A native build knows its own version: it embeds the web build and has no /version.json.
export type AppEnvironment = 'dev' | 'preprod' | 'prod';

const ENVIRONMENTS: readonly string[] = ['dev', 'preprod', 'prod'];

@Injectable({ providedIn: 'root' })
export class AppVersionService {
  private readonly shell = inject(DOCUMENT).defaultView?.nativeShell;

  readonly version = signal(this.shell?.version ?? 'dev');
  /** The commit of the image, empty in dev and in a native build. */
  readonly commit = signal('');
  readonly major = computed(() => this.version().split('.')[0]);
  // ng serve has no /version.json, so a dev build names itself. A native build ships as prod.
  readonly environment = signal<AppEnvironment>(!this.shell && isDevMode() ? 'dev' : 'prod');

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
      if (isCommit(body)) {
        this.commit.set(body.commit.slice(0, 7));
      }
      if (isEnvironment(body)) {
        this.environment.set(body.environment);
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

function isCommit(body: unknown): body is { commit: string } {
  return (
    typeof body === 'object' && body !== null && 'commit' in body && typeof body.commit === 'string'
  );
}

function isEnvironment(body: unknown): body is { environment: AppEnvironment } {
  return (
    typeof body === 'object' &&
    body !== null &&
    'environment' in body &&
    typeof body.environment === 'string' &&
    ENVIRONMENTS.includes(body.environment)
  );
}

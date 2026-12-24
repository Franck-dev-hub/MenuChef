import { Injectable, signal } from '@angular/core';

export interface Notice {
  readonly message: string;
  readonly until: Date | null;
}

const NOTHING: Notice = { message: '', until: null };

/** What an admin tells the visitors during maintenance, read from the API's 503. */
@Injectable({ providedIn: 'root' })
export class MaintenanceNotice {
  readonly notice = signal(NOTHING);

  /** Any other 503, such as the proxy's during a deploy, says nothing more. */
  read(body: unknown): void {
    const { message, until } = (typeof body === 'object' && body !== null ? body : {}) as {
      message?: unknown;
      until?: unknown;
    };
    const at = typeof until === 'string' ? new Date(until) : null;
    this.notice.set({
      message: typeof message === 'string' ? message : '',
      until: at && !Number.isNaN(at.getTime()) ? at : null,
    });
  }
}

import { Injectable, signal } from '@angular/core';

export interface Failure {
  readonly method: string;
  readonly path: string;
  readonly status: number;
  readonly at: string;
}

/** The last API call that failed, for the error report to say which one broke the page. */
@Injectable({ providedIn: 'root' })
export class LastFailure {
  readonly failure = signal<Failure | null>(null);
}

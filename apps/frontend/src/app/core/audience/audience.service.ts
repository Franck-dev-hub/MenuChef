import { Injectable } from '@angular/core';

// Without the interest option nothing is measured: the interest question stays hidden.
@Injectable({ providedIn: 'root' })
export class AudienceService {
  /** Counts a view. True when the user already answered, null when nothing is measured. */
  readonly view: (feature: string, page: string) => Promise<boolean | null> = () =>
    Promise.resolve(null);
  /** Interested or not. False when the answer could not be saved. */
  readonly answer: (feature: string, page: string, interested: boolean) => Promise<boolean> = () =>
    Promise.resolve(false);
  /** Takes the answer back. False when that could not be saved. */
  readonly undo: (feature: string) => Promise<boolean> = () => Promise.resolve(false);
}

import { CanMatchFn, UrlSegment } from '@angular/router';

/** The texts of the About page: their wording lives in public/i18n/legal/, which the project owns. */
export const LEGAL_PAGES = [
  'legal-notice',
  'terms',
  'privacy',
  'cookies',
  'faq',
  'contact',
  'accessibility',
] as const;
export type LegalPage = (typeof LEGAL_PAGES)[number];

/** A legal/:page URL for a text that does not exist falls through to the 404. */
export const knownLegalPage: CanMatchFn = (_route, segments: UrlSegment[]) =>
  LEGAL_PAGES.some((page) => page === segments[1]?.path);

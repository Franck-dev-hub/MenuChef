import { DOCUMENT } from '@angular/common';
import { Injectable, inject, isDevMode, signal } from '@angular/core';
import { NavigationEnd, Router } from '@angular/router';
import { filter } from 'rxjs';
import '../platform/native-shell';

type Command = readonly unknown[];

declare global {
  interface Window {
    _paq?: Command[];
  }
}

// Kept in the browser: a cookie for it would itself need consent, and Matomo sets none here.
export const AUDIENCE_OPT_OUT_KEY = 'menuchef.audience-opt-out';

// The tags Matomo reads in the URL to count a campaign.
const CAMPAIGN = /^(mtm|pk|utm)_/;

// Mailed links carry an email and a signature: the rest of the query never reaches Matomo.
function withoutSecrets(url: string, origin: string): string {
  const { pathname, searchParams } = new URL(url, origin);
  const kept = new URLSearchParams([...searchParams].filter(([name]) => CAMPAIGN.test(name)));

  // Absolute: Matomo would resolve a path against the current URL, email and signature included.
  return origin + pathname + (kept.size > 0 ? `?${kept}` : '');
}

// Site 1 is the first site set up in Matomo. Nothing is sent in dev.
@Injectable({ providedIn: 'root' })
export class AnalyticsService {
  private readonly document = inject(DOCUMENT);
  private readonly router = inject(Router);

  /** False once the visitor objects, from the cookies page. */
  readonly measured = signal(localStorage.getItem(AUDIENCE_OPT_OUT_KEY) !== '1');

  start(siteId = 1): void {
    const window = this.document.defaultView;
    // A native build has no /matomo/ of its own: the desktop and Android apps go unmeasured.
    if (!window || isDevMode() || window.nativeShell) {
      return;
    }
    const queue = (window._paq ??= []);
    queue.push(['setTrackerUrl', '/matomo/matomo.php'], ['setSiteId', String(siteId)]);
    queue.push(['disableCookies'], ['enableLinkTracking']);

    const script = this.document.createElement('script');
    script.async = true;
    script.src = '/matomo/matomo.js';
    this.document.head.append(script);

    this.router.events
      .pipe(filter((event): event is NavigationEnd => event instanceof NavigationEnd))
      .subscribe((event) => this.track(event.urlAfterRedirects));
  }

  setMeasured(measured: boolean): void {
    this.measured.set(measured);
    if (measured) {
      localStorage.removeItem(AUDIENCE_OPT_OUT_KEY);
    } else {
      localStorage.setItem(AUDIENCE_OPT_OUT_KEY, '1');
    }
  }

  track(url: string): void {
    const queue = this.document.defaultView?._paq;
    if (!queue || !this.measured()) {
      return;
    }
    const { origin } = this.document.location;
    // After a reload, the referrer is a page of the site, whose URL may be a mailed link.
    if (this.document.referrer.startsWith(origin)) {
      queue.push(['setReferrerUrl', '']);
    }
    queue.push(['setCustomUrl', withoutSecrets(url, origin)]);
    queue.push(['setDocumentTitle', this.document.title], ['trackPageView']);
  }
}

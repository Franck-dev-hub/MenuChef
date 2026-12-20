import { DOCUMENT } from '@angular/common';
import { Injectable, inject, isDevMode } from '@angular/core';
import { NavigationEnd, Router } from '@angular/router';
import { filter } from 'rxjs';

type Command = readonly unknown[];

declare global {
  interface Window {
    _paq?: Command[];
  }
}

// Site 1 is the first site set up in Matomo. Nothing is sent in dev.
@Injectable({ providedIn: 'root' })
export class AnalyticsService {
  private readonly document = inject(DOCUMENT);
  private readonly router = inject(Router);

  start(siteId = 1): void {
    const window = this.document.defaultView;
    if (!window || isDevMode()) {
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
      .subscribe((event) => {
        queue.push(
          ['setCustomUrl', event.urlAfterRedirects],
          ['setDocumentTitle', this.document.title],
        );
        queue.push(['trackPageView']);
      });
  }
}

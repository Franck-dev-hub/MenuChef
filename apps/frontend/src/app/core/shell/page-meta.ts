import { DOCUMENT, Injectable, inject } from '@angular/core';
import { Meta, Title } from '@angular/platform-browser';
import { TranslocoService } from '@jsverse/transloco';
import { DEFAULT_LANGUAGE, LANGUAGES } from '../i18n/languages';

// The pages a visitor reaches without an account, as sitemap.xml lists them.
const PUBLIC_PAGE = /^\/[^/]+(\/about|\/legal\/[^/]+)?\/?$/;

/**
 * What a page tells browsers and search engines, read from the page itself so a new screen needs
 * nothing: its title from its h1 (RGAA 8.6), its canonical URL and languages, or noindex.
 */
@Injectable({ providedIn: 'root' })
export class PageMeta {
  private readonly document = inject(DOCUMENT);
  private readonly title = inject(Title);
  private readonly meta = inject(Meta);
  private readonly transloco = inject(TranslocoService);
  // index.html carries the app's name: the landing keeps it alone.
  private readonly name = this.title.getTitle();
  private scheduled = false;

  watch(): void {
    const view = this.document.defaultView;
    if (!view?.MutationObserver) {
      return;
    }
    // The h1 arrives after the route, then changes with the language: the body tells both.
    new view.MutationObserver(() => this.schedule(view)).observe(this.document.body, {
      childList: true,
      subtree: true,
      characterData: true,
    });
    // The landing's lead says what the app does: it describes every page.
    this.transloco.selectTranslate('hero.lead', {}, 'landing').subscribe((lead) => {
      this.meta.updateTag({ name: 'description', content: lead });
      this.meta.updateTag({ property: 'og:description', content: lead });
    });
  }

  update(): void {
    const path = this.document.location.pathname;
    const h1 = this.document.querySelector<HTMLElement>('main h1');
    // An h1 that is only the app's name says in data-page-title what its page is.
    const heading = h1?.dataset['pageTitle'] ?? h1?.textContent?.trim() ?? '';
    const home = path.split('/').filter(Boolean).length <= 1;
    const title =
      home || !heading || heading === this.name ? this.name : `${heading} - ${this.name}`;
    if (title !== this.title.getTitle()) {
      this.title.setTitle(title);
      this.meta.updateTag({ property: 'og:title', content: title });
    }
    this.links(path, PUBLIC_PAGE.test(path));
  }

  private schedule(view: Window): void {
    if (this.scheduled) {
      return;
    }
    this.scheduled = true;
    view.requestAnimationFrame(() => {
      this.scheduled = false;
      this.update();
    });
  }

  // A public page names its address and its other languages, the rest asks not to be indexed.
  private links(path: string, open: boolean): void {
    const head = this.document.head;
    head.querySelectorAll('link[rel="canonical"], link[hreflang]').forEach((link) => link.remove());
    if (!open) {
      this.meta.updateTag({ name: 'robots', content: 'noindex' });

      return;
    }
    this.meta.removeTag('name="robots"');
    const origin = this.document.location.origin;
    const rest = path.replace(/^\/[^/]+/, '');
    this.add({ rel: 'canonical', href: origin + path });
    this.meta.updateTag({ property: 'og:url', content: origin + path });
    for (const language of LANGUAGES) {
      this.add({ rel: 'alternate', hreflang: language, href: `${origin}/${language}${rest}` });
    }
    this.add({
      rel: 'alternate',
      hreflang: 'x-default',
      href: `${origin}/${DEFAULT_LANGUAGE}${rest}`,
    });
  }

  private add(attributes: Record<string, string>): void {
    const link = this.document.createElement('link');
    for (const [name, value] of Object.entries(attributes)) {
      link.setAttribute(name, value);
    }
    this.document.head.append(link);
  }
}

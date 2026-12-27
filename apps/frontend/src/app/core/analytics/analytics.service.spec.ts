import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { AUDIENCE_OPT_OUT_KEY, AnalyticsService } from './analytics.service';

describe('AnalyticsService', () => {
  beforeEach(() => {
    localStorage.clear();
    window._paq = [];
    TestBed.configureTestingModule({ providers: [provideRouter([])] });
  });

  afterEach(() => {
    delete window._paq;
    vi.restoreAllMocks();
  });

  it('counts a page view by default', () => {
    TestBed.inject(AnalyticsService).track('/fr');

    expect(window._paq).toContainEqual(['trackPageView']);
  });

  it.each([
    ['/fr/reset-password?email=me@mail.test&expires=1&hash=secret', '/fr/reset-password'],
    ['/fr/confirm-email?current=me@mail.test&_hash=secret#top', '/fr/confirm-email'],
    ['/fr?mtm_campaign=spring&token=secret', '/fr?mtm_campaign=spring'],
  ])('sends %s without its secrets', (url, sent) => {
    TestBed.inject(AnalyticsService).track(url);

    expect(window._paq?.[0]).toEqual(['setCustomUrl', location.origin + sent]);
  });

  it.each([
    [`${location.origin}/fr/reset-password?hash=secret`, true],
    ['https://search.test/', false],
  ])('hides the referrer %s: %s', (referrer, hidden) => {
    vi.spyOn(document, 'referrer', 'get').mockReturnValue(referrer);

    TestBed.inject(AnalyticsService).track('/fr');

    expect(window._paq?.some(([name]) => name === 'setReferrerUrl')).toBe(hidden);
  });

  it('sends nothing once the visitor objects, and remembers it', () => {
    TestBed.inject(AnalyticsService).setMeasured(false);
    TestBed.resetTestingModule();
    TestBed.configureTestingModule({ providers: [provideRouter([])] });
    const analytics = TestBed.inject(AnalyticsService);

    analytics.track('/fr');

    expect(analytics.measured()).toBe(false);
    expect(window._paq).toEqual([]);
    expect(localStorage.getItem(AUDIENCE_OPT_OUT_KEY)).toBe('1');
  });

  it('counts again once the visitor changes their mind', () => {
    const analytics = TestBed.inject(AnalyticsService);
    analytics.setMeasured(false);
    analytics.setMeasured(true);

    analytics.track('/fr');

    expect(window._paq).toContainEqual(['trackPageView']);
    expect(localStorage.getItem(AUDIENCE_OPT_OUT_KEY)).toBeNull();
  });
});

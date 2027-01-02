import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import en from '../../../../../public/i18n/ui/fr.json';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import { AppEnvironment, AppVersionService } from '../../../core/version/app-version.service';
import { EnvironmentBanner } from './environment-banner';

describe('EnvironmentBanner', () => {
  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: translocoTesting({ 'en-GB': {}, 'ui/en-GB': en }),
      providers: [translocoTestingProviders, provideRouter([])],
    });
  });

  afterEach(() => sessionStorage.clear());

  const render = (environment: AppEnvironment) => {
    TestBed.inject(AppVersionService).environment.set(environment);
    const fixture = TestBed.createComponent(EnvironmentBanner);
    fixture.detectChanges();
    const element = fixture.nativeElement as HTMLElement;

    return { fixture, element, tab: () => element.querySelector<HTMLButtonElement>('button') };
  };
  const toolbar = (element: HTMLElement) =>
    vi.waitFor(() => {
      const found = element.querySelector('app-environment-toolbar');
      expect(found).not.toBeNull();
    });
  const escape = () =>
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));

  it('starts folded, its corner named for screen readers', () => {
    const { element, tab } = render('preprod');

    expect(element.querySelector('.environment-banner--preprod')).not.toBeNull();
    expect(tab()?.textContent?.trim()).toBe('');
    expect(tab()?.getAttribute('aria-label')).toBe(en.environment.preprod);
    expect(tab()?.getAttribute('aria-expanded')).toBe('false');
  });

  it('opens on a click, stays open after a reload, and folds on the next click', async () => {
    const { element, fixture, tab } = render('preprod');
    tab()?.click();
    await toolbar(element);
    expect(tab()?.textContent?.trim()).toBe(en.environment.preprod);

    const reloaded = TestBed.createComponent(EnvironmentBanner);
    reloaded.detectChanges();
    await toolbar(reloaded.nativeElement as HTMLElement);
    reloaded.destroy();

    tab()?.click();
    await fixture.whenStable();
    expect(element.querySelector('app-environment-toolbar')).toBeNull();
  });

  it('closes the open menu on Escape, then the bar', async () => {
    const { element, fixture, tab } = render('preprod');
    tab()?.click();
    await toolbar(element);
    const menu = element.querySelector('details') as HTMLDetailsElement;
    menu.open = true;

    escape();
    await fixture.whenStable();
    expect(menu.open).toBe(false);
    expect(element.querySelector('app-environment-toolbar')).not.toBeNull();

    escape();
    await fixture.whenStable();
    expect(element.querySelector('app-environment-toolbar')).toBeNull();
  });

  it('shows nothing in prod', () => {
    expect(render('prod').element.querySelector('.environment-banner')).toBeNull();
  });
});

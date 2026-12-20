import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { DEFAULT_LANGUAGE } from '../../core/i18n/languages';
import { translocoTesting, translocoTestingProviders } from '../../../testing/transloco-testing';
import en from '../../../../public/i18n/ui/fr.json';
import { ErrorPage } from './error-page';

function render(code?: string): HTMLElement {
  TestBed.configureTestingModule({
    imports: [
      ErrorPage,
      ...translocoTesting({ [DEFAULT_LANGUAGE]: {}, [`ui/${DEFAULT_LANGUAGE}`]: en }),
    ],
    providers: [provideRouter([]), ...translocoTestingProviders],
  });
  const fixture = TestBed.createComponent(ErrorPage);
  if (code) {
    fixture.componentRef.setInput('code', code);
  }
  fixture.detectChanges();

  return fixture.nativeElement as HTMLElement;
}

describe('ErrorPage', () => {
  it('shows the code it is given, with a page heading', () => {
    const page = render('500');

    expect(page.querySelector('.status-page__code')?.textContent).toBe('500');
    expect(page.querySelector('h1')).not.toBeNull();
  });

  it('falls back to 404 for a code it does not know', () => {
    expect(render('418').querySelector('.status-page__code')?.textContent).toBe('404');
  });

  it('shows a works sign and a retry during maintenance', () => {
    const page = render('503');

    expect(page.querySelector('.error-page__home')).toBeNull();
    expect(page.querySelectorAll('button.button')).toHaveLength(1);
    expect(page.querySelector('.status-page__code')).toBeNull();
    expect(page.querySelector('.status-page__glyph')).not.toBeNull();
  });
});

import { TestBed } from '@angular/core/testing';
import { By } from '@angular/platform-browser';
import { DEFAULT_LANGUAGE } from '../../../core/i18n/languages';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import en from '../../../../../public/i18n/ui/fr.json';
import { InterestPoll } from '../interest-poll/interest-poll';
import { FeatureTeaser } from './feature-teaser';

describe('FeatureTeaser', () => {
  beforeEach(() =>
    vi.stubGlobal(
      'IntersectionObserver',
      class {
        observe = vi.fn();
        disconnect = vi.fn();
      },
    ),
  );

  afterEach(() => vi.unstubAllGlobals());

  it('shows its box until the account has answered', () => {
    TestBed.configureTestingModule({
      imports: [
        FeatureTeaser,
        ...translocoTesting({ [DEFAULT_LANGUAGE]: {}, [`ui/${DEFAULT_LANGUAGE}`]: en }),
      ],
      providers: [...translocoTestingProviders],
    });
    const fixture = TestBed.createComponent(FeatureTeaser);
    fixture.componentRef.setInput('feature', 'price-filter');
    fixture.componentRef.setInput('heading', 'Price filter');
    fixture.detectChanges();
    const element = fixture.nativeElement as HTMLElement;
    const poll = fixture.debugElement.query(By.directive(InterestPoll))
      .componentInstance as InterestPoll;
    expect(element.querySelector('h2')).toBeNull();

    poll.answered.emit(false);
    fixture.detectChanges();
    expect(element.querySelector('h2')?.textContent).toContain('Price filter');

    poll.answered.emit(true);
    fixture.detectChanges();
    expect(element.querySelector('h2')).toBeNull();
  });
});

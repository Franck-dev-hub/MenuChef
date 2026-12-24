import { ComponentFixture, TestBed } from '@angular/core/testing';
import { AudienceService } from '../../../core/audience/audience.service';
import { DEFAULT_LANGUAGE } from '../../../core/i18n/languages';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import en from '../../../../../public/i18n/ui/fr.json';
import { ToastService } from '../toast/toast.service';
import { InterestPoll } from './interest-poll';

describe('InterestPoll', () => {
  let fixture: ComponentFixture<InterestPoll>;
  let scrollTo: (inView: boolean) => void;
  const view = vi.fn<(feature: string, page: string) => Promise<boolean | null>>();
  const answer = vi.fn<(feature: string, page: string, interested: boolean) => Promise<boolean>>();
  const undo = vi.fn<(feature: string) => Promise<boolean>>();
  const buttons = () => [
    ...(fixture.nativeElement as HTMLElement).querySelectorAll<HTMLButtonElement>('button'),
  ];
  const alert = () => (fixture.nativeElement as HTMLElement).querySelector('[role="alert"]');
  const toasts = () => TestBed.inject(ToastService).toasts();
  const answered = vi.fn<(answered: boolean) => void>();

  async function settle(): Promise<void> {
    await fixture.whenStable();
    fixture.detectChanges();
  }

  async function show(alreadyAnswered: boolean | null): Promise<void> {
    view.mockReset().mockResolvedValue(alreadyAnswered);
    undo.mockReset().mockResolvedValue(true);
    answer.mockReset().mockResolvedValue(true);
    // jsdom lays nothing out: the test says when the question comes into view.
    vi.stubGlobal(
      'IntersectionObserver',
      class {
        constructor(callback: (entries: { isIntersecting: boolean }[]) => void) {
          scrollTo = (isIntersecting) => callback([{ isIntersecting }]);
        }
        observe = vi.fn();
        disconnect = vi.fn();
      },
    );
    TestBed.configureTestingModule({
      imports: [
        InterestPoll,
        ...translocoTesting({ [DEFAULT_LANGUAGE]: {}, [`ui/${DEFAULT_LANGUAGE}`]: en }),
      ],
      providers: [
        { provide: AudienceService, useValue: { view, answer, undo } },
        ...translocoTestingProviders,
      ],
    });
    fixture = TestBed.createComponent(InterestPoll);
    fixture.componentRef.setInput('feature', 'price-filter');
    fixture.componentRef.setInput('label', 'Price filter');
    answered.mockReset();
    fixture.componentInstance.answered.subscribe(answered);
    fixture.detectChanges();
    await settle();
  }

  afterEach(() => vi.unstubAllGlobals());

  it('counts a view once it is on screen only', async () => {
    await show(false);
    scrollTo(false);
    expect(view).not.toHaveBeenCalled();

    scrollTo(true);
    await settle();

    expect(view).toHaveBeenCalledExactlyOnceWith('price-filter', '/');
    expect(buttons()).toHaveLength(2);
  });

  it('stays hidden when nothing is measured', async () => {
    await show(null);
    scrollTo(true);
    await settle();

    expect(buttons()).toHaveLength(0);
    expect(answered).toHaveBeenCalledExactlyOnceWith(false);
  });

  it.each([
    ['yes', 0, true],
    ['no', 1, false],
  ])('takes one %s, then leaves a notice only', async (_, index, interested) => {
    await show(false);
    scrollTo(true);
    await settle();

    buttons()[index].click();
    await settle();

    expect(answer).toHaveBeenCalledExactlyOnceWith('price-filter', '/', interested);
    expect(buttons()).toHaveLength(0);
    const text = interested ? en.soon.saidInterested : en.soon.saidNotInterested;
    expect(toasts().map((toast) => toast.message)).toEqual([
      text.replace('{feature}', 'Price filter'),
    ]);
    expect(answered).toHaveBeenLastCalledWith(true);
  });

  it('asks again once the answer is undone', async () => {
    await show(false);
    scrollTo(true);
    await settle();
    buttons()[0].click();
    await settle();

    toasts()[0].action?.run();
    await settle();

    expect(undo).toHaveBeenCalledExactlyOnceWith('price-filter');
    expect(buttons()).toHaveLength(2);
    expect(answered).toHaveBeenLastCalledWith(false);
  });

  it('asks nothing more of a user who already answered', async () => {
    await show(true);
    scrollTo(true);
    await settle();

    expect(buttons()).toHaveLength(0);
    expect(toasts()).toHaveLength(0);
    expect(answered).toHaveBeenCalledExactlyOnceWith(true);
  });

  it('keeps the buttons when the answer is lost', async () => {
    await show(false);
    answer.mockResolvedValue(false);
    scrollTo(true);
    await settle();

    buttons()[0].click();
    await settle();

    expect(alert()).not.toBeNull();
    expect(toasts()).toHaveLength(0);
    expect(buttons().map((button) => button.disabled)).toEqual([false, false]);
  });
});

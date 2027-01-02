import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { AuthService } from '../../../core/auth/auth.service';
import {
  EmailVerificationService,
  PendingAccount,
} from '../../../core/auth/email-verification.service';
import { DEFAULT_LANGUAGE } from '../../../core/i18n/languages';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import auth from '../../../../../public/i18n/auth/fr.json';
import { VerifyEmailPage } from './verify-email-page';

const LINK = { email: 'ada@example.com', expires: 12, hash: 'h' };

describe('VerifyEmailPage', () => {
  const verify = vi.fn(() => Promise.resolve({ ok: true }));
  const resend = vi.fn(() => Promise.resolve({ ok: true }));

  async function open(
    answer: PendingAccount | string,
  ): Promise<{ fixture: ComponentFixture<VerifyEmailPage>; page: HTMLElement }> {
    verify.mockClear();
    resend.mockClear();
    TestBed.configureTestingModule({
      imports: [
        VerifyEmailPage,
        ...translocoTesting({ [DEFAULT_LANGUAGE]: {}, [`auth/${DEFAULT_LANGUAGE}`]: auth }),
      ],
      providers: [
        provideRouter([]),
        ...translocoTestingProviders,
        { provide: AuthService, useValue: { load: () => Promise.resolve(null) } },
        {
          provide: EmailVerificationService,
          useValue: { check: () => Promise.resolve(answer), verify, resend },
        },
        {
          provide: ActivatedRoute,
          useValue: {
            snapshot: {
              queryParamMap: convertToParamMap({
                email: LINK.email,
                _expiration: '12',
                _hash: 'h',
              }),
            },
          },
        },
      ],
    });
    const fixture = TestBed.createComponent(VerifyEmailPage);
    await fixture.whenStable();
    fixture.detectChanges();

    return { fixture, page: fixture.nativeElement as HTMLElement };
  }

  const panel = (page: HTMLElement): HTMLElement =>
    page.querySelector<HTMLElement>('.auth-card__panel')!;

  it('names the account and confirms only on the button', async () => {
    const { fixture, page } = await open({ username: 'ada', verified: false });

    expect(panel(page).textContent).toContain('ada');
    expect(panel(page).textContent).toContain(auth.verifyEmail.warning);
    expect(verify).not.toHaveBeenCalled();

    panel(page).querySelector('button')!.click();
    await fixture.whenStable();
    fixture.detectChanges();

    expect(verify).toHaveBeenCalledWith(LINK);
    expect(panel(page).querySelector('[role="status"]')?.textContent).toContain(
      auth.verifyEmail.done,
    );
  });

  it('offers a new link once this one expired', async () => {
    const { fixture, page } = await open('invalid_link');
    expect(panel(page).querySelector('[role="alert"]')?.textContent).toContain(
      auth.verifyEmail.invalid,
    );

    panel(page).querySelector('button')!.click();
    await fixture.whenStable();
    fixture.detectChanges();

    expect(resend).toHaveBeenCalledWith(LINK.email, DEFAULT_LANGUAGE);
    expect(panel(page).querySelector('[role="status"]')?.textContent).toContain(auth.resend.sent);
  });
});

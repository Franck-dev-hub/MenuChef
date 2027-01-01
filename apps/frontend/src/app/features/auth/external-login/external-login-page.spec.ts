import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, Router, convertToParamMap, provideRouter } from '@angular/router';
import { AuthService } from '../../../core/auth/auth.service';
import { ExternalLoginService, ExternalRefusal } from '../../../core/auth/external-login.service';
import { DEFAULT_LANGUAGE, LANGUAGES } from '../../../core/i18n/languages';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import auth from '../../../../../public/i18n/auth/fr.json';
import { ExternalLoginPage } from './external-login-page';

describe('ExternalLoginPage', () => {
  const render = async (
    query: Record<string, string>,
    answers: (ExternalRefusal | null)[] = [],
    trip: object = { intent: 'login' },
    linked: object = { ok: true },
    user: object | null = null,
  ) => {
    const external = {
      trip: () => trip,
      enter: vi.fn(() => Promise.resolve(answers.shift() ?? null)),
      mailLink: vi.fn(() => Promise.resolve({ ok: true })),
      finishLink: vi.fn(() => Promise.resolve(linked)),
    };
    TestBed.configureTestingModule({
      imports: [
        ExternalLoginPage,
        ...translocoTesting({ [DEFAULT_LANGUAGE]: {}, [`auth/${DEFAULT_LANGUAGE}`]: auth }),
      ],
      providers: [
        provideRouter([]),
        ...translocoTestingProviders,
        {
          provide: ActivatedRoute,
          useValue: { snapshot: { queryParamMap: convertToParamMap(query) } },
        },
        { provide: ExternalLoginService, useValue: external },
        // The header asks who is signed in: no one.
        { provide: AuthService, useValue: { load: () => Promise.resolve(null), user: () => user } },
      ],
    });
    const router = TestBed.inject(Router);
    const byUrl = vi.spyOn(router, 'navigateByUrl').mockResolvedValue(true);
    const navigate = vi.spyOn(router, 'navigate').mockResolvedValue(true);
    const fixture = TestBed.createComponent(ExternalLoginPage);
    const page = fixture.nativeElement as HTMLElement;
    const settle = async (): Promise<void> => {
      fixture.detectChanges();
      await fixture.whenStable();
      fixture.detectChanges();
    };
    await settle();
    const submit = async (autocomplete: string, value: string): Promise<void> => {
      const input = page.querySelector<HTMLInputElement>(`input[autocomplete="${autocomplete}"]`)!;
      input.value = value;
      input.dispatchEvent(new Event('input'));
      page.querySelector('form')?.dispatchEvent(new Event('submit'));
      await settle();
    };

    return { page, external, byUrl, navigate, settle, submit };
  };

  it('signs in at once, then goes back where the login started', async () => {
    const { external, byUrl } = await render({ code: 'c' }, [null], {
      intent: 'login',
      back: '/fr/settings',
    });

    expect(external.enter).toHaveBeenCalledTimes(1);
    expect(byUrl).toHaveBeenCalledWith('/fr/settings', { replaceUrl: true });
  });

  it("goes back in the account's language, when it has one", async () => {
    const own = LANGUAGES.at(-1) ?? DEFAULT_LANGUAGE;
    const trip = { intent: 'login', back: `/${DEFAULT_LANGUAGE}/settings?tab=1` };
    const { byUrl } = await render({ code: 'c' }, [null], trip, { ok: true }, { language: own });

    expect(byUrl).toHaveBeenCalledWith(`/${own}/settings?tab=1`, { replaceUrl: true });
  });

  it('never leaves the app on the way back', async () => {
    const { byUrl } = await render({ code: 'c' }, [null], {
      intent: 'login',
      back: '//evil.example',
    });

    expect(byUrl).toHaveBeenCalledWith(`/${DEFAULT_LANGUAGE}`, { replaceUrl: true });
  });

  it('asks the password of an account that has the address, then its 2FA code', async () => {
    const { page, external, submit, byUrl } = await render({ code: 'c' }, [
      { error: 'link_needed', email: 'ada@example.com' },
      { error: 'code_required' },
      null,
    ]);
    expect(page.textContent).toContain('ada@example.com');
    expect(page.querySelector('[role="alert"]')).toBeNull();

    await submit('current-password', 'secret');
    await submit('one-time-code', ' 123456 ');

    expect(external.enter).toHaveBeenLastCalledWith('c', {
      password: 'secret',
      code: '123456',
      resume: undefined,
    });
    expect(byUrl).toHaveBeenCalled();
  });

  it('mails a link instead of the password', async () => {
    const { page, external, settle } = await render({ code: 'c' }, [
      { error: 'link_needed', email: 'ada@example.com' },
    ]);
    [...page.querySelectorAll<HTMLButtonElement>('app-button button')]
      .find((button) => button.textContent?.trim() === auth.external.mail)
      ?.click();
    await settle();

    expect(external.mailLink).toHaveBeenCalledWith('c');
    expect(page.querySelector('form')).toBeNull();
    expect(page.querySelector('[role="status"]')?.textContent).toContain('ada@example.com');
  });

  it('says why the provider sent no code, and signs no one in', async () => {
    const { page, external } = await render({ error: 'cancelled' });
    expect(page.querySelector('[role="alert"]')?.textContent).toContain(auth.failure.cancelled);
    expect(external.enter).not.toHaveBeenCalled();
  });

  it('links the account signed in, and goes back to its settings', async () => {
    const { external, navigate } = await render({ code: 'c' }, [], { intent: 'link' });

    expect(external.finishLink).toHaveBeenCalledWith('c');
    expect(external.enter).not.toHaveBeenCalled();
    expect(navigate).toHaveBeenCalledWith(['/', DEFAULT_LANGUAGE, 'settings'], {
      replaceUrl: true,
    });
  });

  it('goes back to the settings when the link fails, without trying to log in', async () => {
    const { page, external } = await render({ code: 'c' }, [], { intent: 'link' }, { ok: false });

    expect(page.querySelector('[role="alert"]')?.textContent).toContain(auth.failure.unknown);
    expect(page.querySelector('app-button')).toBeNull();
    expect(page.querySelector('.auth-card__foot')?.textContent).toContain(
      auth.forgot.backToSettings,
    );
    expect(external.enter).not.toHaveBeenCalled();
  });
});

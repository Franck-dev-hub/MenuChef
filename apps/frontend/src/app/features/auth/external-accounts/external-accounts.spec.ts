import { TestBed } from '@angular/core/testing';
import { AuthService } from '../../../core/auth/auth.service';
import { ExternalAccount, ExternalLoginService } from '../../../core/auth/external-login.service';
import { TwoFactorService } from '../../../core/auth/two-factor.service';
import { DEFAULT_LANGUAGE } from '../../../core/i18n/languages';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import auth from '../../../../../public/i18n/auth/fr.json';
import { ExternalAccounts } from './external-accounts';

const NONE: ExternalAccount = { provider: 'fake', label: 'Fake', account: null };
const LINKED: ExternalAccount = { ...NONE, account: 'ada@example.com' };

describe('ExternalAccounts', () => {
  const { showModal, close } = HTMLDialogElement.prototype;

  // jsdom has no modal dialog: these mimic the browser's open and close.
  beforeAll(() => {
    HTMLDialogElement.prototype.showModal = function (this: HTMLDialogElement) {
      this.setAttribute('open', '');
    };
    HTMLDialogElement.prototype.close = function (this: HTMLDialogElement) {
      this.removeAttribute('open');
      this.dispatchEvent(new Event('close'));
    };
  });

  afterAll(() => {
    HTMLDialogElement.prototype.showModal = showModal;
    HTMLDialogElement.prototype.close = close;
  });

  const render = async (accounts: ExternalAccount[], hasPassword: boolean) => {
    const external = {
      possible: true,
      accounts: () => Promise.resolve(accounts),
      link: vi.fn(() => Promise.resolve({ ok: true })),
      remove: vi.fn(() => Promise.resolve({ ok: true })),
    };
    TestBed.configureTestingModule({
      imports: [
        ExternalAccounts,
        ...translocoTesting({ [DEFAULT_LANGUAGE]: {}, [`auth/${DEFAULT_LANGUAGE}`]: auth }),
      ],
      providers: [
        ...translocoTestingProviders,
        { provide: ExternalLoginService, useValue: external },
        {
          provide: AuthService,
          useValue: {
            user: () => ({ hasPassword }),
            mailCode: () => Promise.resolve({ ok: true }),
          },
        },
        {
          provide: TwoFactorService,
          useValue: { state: () => Promise.resolve({ ok: true, value: { on: false } }) },
        },
      ],
    });
    const fixture = TestBed.createComponent(ExternalAccounts);
    const block = fixture.nativeElement as HTMLElement;
    const settle = async (): Promise<void> => {
      fixture.detectChanges();
      await fixture.whenStable();
      fixture.detectChanges();
    };
    await settle();
    block.querySelector<HTMLButtonElement>('.settings-section__row button')?.click();
    await settle();

    return { block, external, settle };
  };

  it('shows nothing without a provider', async () => {
    const { block } = await render([], true);

    expect(block.querySelector('.settings-section__row')).toBeNull();
  });

  it('links after the password', async () => {
    const { block, external, settle } = await render([NONE], true);
    const input = block.querySelector<HTMLInputElement>('dialog input[type="password"]')!;
    input.value = 'secret';
    input.dispatchEvent(new Event('input'));
    block.querySelector('dialog form')?.dispatchEvent(new Event('submit'));
    await settle();

    expect(external.link).toHaveBeenCalledWith('fake', {
      password: 'secret',
      mailCode: '',
      code: '',
    });
  });

  it('asks a mailed code when the account has no password', async () => {
    const { block } = await render([LINKED, { ...LINKED, provider: 'other' }], false);

    expect(block.querySelector('dialog input[type="password"]')).toBeNull();
    expect(block.querySelector('dialog')?.textContent).toContain(auth.mailCode.send);
  });

  it('keeps the last way in until a password exists', async () => {
    const { block } = await render([LINKED], false);

    expect(block.querySelector('dialog form')).toBeNull();
    expect(block.querySelector('dialog')?.textContent).toContain(auth.failure.last_login);
  });
});

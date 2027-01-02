import { TestBed } from '@angular/core/testing';
import { AuthService } from '../../../core/auth/auth.service';
import { TwoFactorService, TwoFactorState } from '../../../core/auth/two-factor.service';
import { DEFAULT_LANGUAGE } from '../../../core/i18n/languages';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import auth from '../../../../../public/i18n/auth/fr.json';
import { TwoFactorSettings } from './two-factor-settings';

describe('TwoFactorSettings', () => {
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

  const render = async (state: TwoFactorState, roles: readonly string[] = []) => {
    TestBed.configureTestingModule({
      imports: [
        TwoFactorSettings,
        ...translocoTesting({ [DEFAULT_LANGUAGE]: {}, [`auth/${DEFAULT_LANGUAGE}`]: auth }),
      ],
      providers: [
        ...translocoTestingProviders,
        { provide: AuthService, useValue: { user: () => ({ roles }) } },
        {
          provide: TwoFactorService,
          useValue: {
            state: () => Promise.resolve({ ok: true, value: state }),
            start: () =>
              Promise.resolve({ ok: true, value: { secret: 'ABCDEFGH', uri: '', qr: '' } }),
          },
        },
      ],
    });
    const fixture = TestBed.createComponent(TwoFactorSettings);
    fixture.detectChanges();
    await fixture.whenStable();
    fixture.detectChanges();

    return { fixture, block: fixture.nativeElement as HTMLElement };
  };
  // The password field has its own show button: only the action buttons count.
  const buttons = (block: HTMLElement): string[] =>
    [...block.querySelectorAll('app-button button')].map(
      (button) => button.textContent?.trim() ?? '',
    );

  it('offers one button while off', async () => {
    const { block } = await render({ on: false, backupCodes: 0 });

    expect(block.textContent).toContain(auth.twoFactor.off);
    expect(buttons(block)).toEqual([auth.twoFactor.start]);
  });

  it('turns off in a dialog that warns and asks the password', async () => {
    const { fixture, block } = await render({ on: true, backupCodes: 10 });
    expect(block.querySelector('form')).toBeNull();
    expect(buttons(block)).toEqual([auth.twoFactor.disable.submit, auth.twoFactor.backup.label]);

    block.querySelectorAll<HTMLButtonElement>('app-button button')[0].click();
    fixture.detectChanges();

    const dialog = block.querySelector('dialog');
    expect(dialog?.open).toBe(true);
    expect(dialog?.textContent).toContain(auth.twoFactor.disable.lead);
    expect(dialog?.textContent).not.toContain(auth.twoFactor.disable.admin);
    expect(dialog?.querySelector('input[type="password"]')).not.toBeNull();
  });

  it('warns an admin that the role goes too', async () => {
    const { fixture, block } = await render({ on: true, backupCodes: 10 }, ['ROLE_ADMIN']);

    block.querySelector<HTMLButtonElement>('app-button button')?.click();
    fixture.detectChanges();

    expect(block.querySelector('dialog')?.textContent).toContain(auth.twoFactor.disable.admin);
  });

  it('asks the password, then sets up in a dialog that hides the key until asked', async () => {
    const { fixture, block } = await render({ on: false, backupCodes: 0 });
    block.querySelector<HTMLButtonElement>('app-button button')?.click();
    fixture.detectChanges();

    expect(block.querySelector('dialog')?.open).toBe(true);
    expect(block.querySelector('dialog input[type="password"]')).not.toBeNull();
    block.querySelector('dialog form')?.dispatchEvent(new Event('submit'));
    await fixture.whenStable();
    fixture.detectChanges();

    expect(block.textContent).toContain(auth.twoFactor.setup.code);
    expect(block.querySelector('code')).toBeNull();

    [...block.querySelectorAll<HTMLButtonElement>('app-button button')]
      .find((button) => button.textContent?.trim() === auth.twoFactor.setup.manual)
      ?.click();
    fixture.detectChanges();

    expect(block.querySelector('code')?.textContent).toBe('ABCD EFGH');
  });
});

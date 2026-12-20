import { Component, signal, viewChild } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { AccountService } from '../../../core/account/account.service';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import en from '../../../../../public/i18n/ui/fr.json';
import { AccountPanel, PULL_TO_CLOSE } from './account-panel';

@Component({
  imports: [AccountPanel],
  template: `<app-account-panel name="Menu Chef" />`,
})
class Host {
  readonly panel = viewChild.required(AccountPanel);
}

describe('AccountPanel', () => {
  const { showModal, close } = HTMLDialogElement.prototype;
  const { matchMedia } = window;
  const { setPointerCapture } = Element.prototype;

  // jsdom has no modal dialog, no media query and no pointer capture: these stand in, phone-sized.
  beforeAll(() => {
    HTMLDialogElement.prototype.showModal = function (this: HTMLDialogElement) {
      this.setAttribute('open', '');
    };
    HTMLDialogElement.prototype.close = function (this: HTMLDialogElement) {
      this.removeAttribute('open');
    };
    window.matchMedia = (query: string) => ({ matches: false, media: query }) as MediaQueryList;
    Element.prototype.setPointerCapture = () => undefined;
  });

  afterAll(() => {
    HTMLDialogElement.prototype.showModal = showModal;
    HTMLDialogElement.prototype.close = close;
    window.matchMedia = matchMedia;
    Element.prototype.setPointerCapture = setPointerCapture;
  });

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: translocoTesting({ 'en-GB': {}, 'ui/en-GB': en }),
      providers: [
        provideRouter([]),
        translocoTestingProviders,
        // The core service: the auth option swaps in its own, with an account.
        {
          provide: AccountService,
          useValue: { account: signal(null), signInPath: null, signOut: () => Promise.resolve() },
        },
      ],
    });
  });

  async function opened() {
    const fixture = TestBed.createComponent(Host);
    await fixture.whenStable();
    fixture.componentInstance.panel().open();
    await fixture.whenStable();
    const element = fixture.nativeElement as HTMLElement;

    return {
      element,
      dialog: element.querySelector('dialog') as HTMLDialogElement,
      grip: element.querySelector('.account-panel__grip') as HTMLElement,
    };
  }

  function pull(grip: HTMLElement, distance: number): void {
    grip.dispatchEvent(new MouseEvent('pointerdown', { clientY: 100, bubbles: true }));
    grip.dispatchEvent(new MouseEvent('pointermove', { clientY: 100 + distance, bubbles: true }));
  }

  it('shows the settings and the version, and no sign out without an account', async () => {
    const { element } = await opened();

    expect(element.textContent).toContain(en.settings.title);
    expect(element.textContent).toContain(en.account.version.replace('{version}', 'dev'));
    expect(element.textContent).not.toContain(en.account.signOut);
  });

  it('follows the finger, then springs back from a short pull', async () => {
    const { dialog, grip } = await opened();

    pull(grip, 60);
    expect(dialog.style.translate).toMatch(/^0(px)? 60px$/);
    grip.dispatchEvent(new MouseEvent('pointerup', { bubbles: true }));

    expect(dialog.open).toBe(true);
    expect(dialog.style.translate).toBe('');
  });

  it('closes past the pull threshold', async () => {
    const { dialog, grip } = await opened();

    pull(grip, PULL_TO_CLOSE + 1);
    grip.dispatchEvent(new MouseEvent('pointerup', { bubbles: true }));

    expect(dialog.open).toBe(false);
  });

  it('closes on Escape', async () => {
    const { dialog } = await opened();

    dialog.dispatchEvent(new Event('cancel', { cancelable: true }));

    expect(dialog.open).toBe(false);
  });
});

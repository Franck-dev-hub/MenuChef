import { Component, signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { translocoTesting } from '../../../../testing/transloco-testing';
import en from '../../../../../public/i18n/ui/fr.json';
import { Dialog } from './dialog';

@Component({
  imports: [Dialog],
  template: `<button type="button" (click)="open.set(true)">Open</button>
    <app-dialog heading="Remove the card?" [dismissible]="dismissible()" [(open)]="open">
      <p>It cannot be undone.</p>
      <button dialogActions type="button">Delete</button>
    </app-dialog>`,
})
class Host {
  readonly open = signal(false);
  readonly dismissible = signal(true);
}

describe('Dialog', () => {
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

  beforeEach(() => {
    TestBed.configureTestingModule({ imports: translocoTesting({ 'en-GB': {}, 'ui/en-GB': en }) });
  });

  async function render(dismissible = true) {
    const fixture = TestBed.createComponent(Host);
    fixture.componentInstance.dismissible.set(dismissible);
    await fixture.whenStable();
    const element = fixture.nativeElement as HTMLElement;
    const opener = element.querySelector('button') as HTMLButtonElement;
    const dialog = element.querySelector('dialog') as HTMLDialogElement;

    opener.focus();
    opener.click();
    await fixture.whenStable();

    return { fixture, opener, dialog };
  }

  it('opens as a modal named by its heading', async () => {
    const { dialog } = await render();
    const heading = dialog.querySelector('h2') as HTMLElement;

    expect(dialog.open).toBe(true);
    expect(dialog.getAttribute('aria-labelledby')).toBe(heading.id);
    expect(heading.textContent).toBe('Remove the card?');
    expect(dialog.querySelector('.dialog__actions button')?.textContent).toBe('Delete');
  });

  it('closes from its close button and gives the focus back', async () => {
    const { fixture, opener, dialog } = await render();
    const closeButton = dialog.querySelector('.dialog__close') as HTMLButtonElement;

    expect(closeButton.getAttribute('aria-label')).toBe(en.close);

    closeButton.click();
    await fixture.whenStable();

    expect(dialog.open).toBe(false);
    expect(fixture.componentInstance.open()).toBe(false);
    expect(document.activeElement).toBe(opener);
  });

  it('follows a close by the browser, as on Escape', async () => {
    const { fixture, dialog } = await render();

    dialog.close();
    await fixture.whenStable();

    expect(fixture.componentInstance.open()).toBe(false);
  });

  it('closes on a click on the backdrop, not on one inside the panel', async () => {
    const { fixture, dialog } = await render();
    const panel = dialog.querySelector('.dialog__panel') as HTMLElement;

    panel.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true }));
    dialog.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await fixture.whenStable();

    expect(fixture.componentInstance.open()).toBe(true);

    dialog.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true }));
    dialog.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await fixture.whenStable();

    expect(fixture.componentInstance.open()).toBe(false);
  });

  it('stays open until answered when it is not dismissible', async () => {
    const { fixture, dialog } = await render(false);
    const escape = new Event('cancel', { cancelable: true });

    dialog.dispatchEvent(escape);
    dialog.close();
    dialog.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true }));
    dialog.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await fixture.whenStable();

    expect(escape.defaultPrevented).toBe(true);
    expect(dialog.open).toBe(true);
    expect(fixture.componentInstance.open()).toBe(true);
  });
});

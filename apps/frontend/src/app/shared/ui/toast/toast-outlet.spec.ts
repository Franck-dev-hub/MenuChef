import { TestBed } from '@angular/core/testing';
import { translocoTesting } from '../../../../testing/transloco-testing';
import en from '../../../../../public/i18n/ui/fr.json';
import { ToastOutlet } from './toast-outlet';
import { ToastService } from './toast.service';

describe('ToastOutlet', () => {
  beforeEach(() => {
    TestBed.configureTestingModule({ imports: translocoTesting({ 'en-GB': {}, 'ui/en-GB': en }) });
  });

  it('shows each toast in a polite live region', async () => {
    const fixture = TestBed.createComponent(ToastOutlet);
    await fixture.whenStable();
    const element = fixture.nativeElement as HTMLElement;

    expect(element.querySelector('.toasts')?.getAttribute('aria-live')).toBe('polite');

    TestBed.inject(ToastService).show('Saved', { tone: 'success', duration: 0 });
    await fixture.whenStable();
    const item = element.querySelector('.toasts__item') as HTMLElement;

    expect(item.textContent).toContain('Saved');
    expect(item.classList).toContain('toasts__item--success');
  });

  it('dismisses a toast from its button', async () => {
    const fixture = TestBed.createComponent(ToastOutlet);
    TestBed.inject(ToastService).show('Saved', { duration: 0 });
    await fixture.whenStable();
    const element = fixture.nativeElement as HTMLElement;
    const dismiss = element.querySelector('.toasts__dismiss') as HTMLButtonElement;

    expect(dismiss.getAttribute('aria-label')).toBe(en.dismiss);

    dismiss.click();
    await fixture.whenStable();

    expect(element.querySelector('.toasts__item')).toBeNull();
  });
});

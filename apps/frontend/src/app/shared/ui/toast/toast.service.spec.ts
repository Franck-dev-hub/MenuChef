import { TestBed } from '@angular/core/testing';
import { TOAST_DURATION, ToastService } from './toast.service';

describe('ToastService', () => {
  let service: ToastService;

  beforeEach(() => {
    vi.useFakeTimers();
    service = TestBed.inject(ToastService);
  });

  afterEach(() => vi.useRealTimers());

  it('lists a toast, as info by default', () => {
    service.show('Saved');

    expect(service.toasts()).toEqual([{ id: 0, message: 'Saved', tone: 'info' }]);
  });

  it('dismisses a toast after its duration', () => {
    service.show('Saved', { tone: 'success' });
    service.show('Slow', { duration: TOAST_DURATION * 2 });

    vi.advanceTimersByTime(TOAST_DURATION);

    expect(service.toasts().map((toast) => toast.message)).toEqual(['Slow']);
  });

  it('keeps a toast of duration 0 until it is dismissed', () => {
    const id = service.show('Read me', { tone: 'danger', duration: 0 });

    vi.advanceTimersByTime(TOAST_DURATION * 10);

    expect(service.toasts()).toHaveLength(1);

    service.dismiss(id);

    expect(service.toasts()).toEqual([]);
  });
});

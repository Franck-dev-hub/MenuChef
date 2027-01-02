import { Component, signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { FormControl, ReactiveFormsModule } from '@angular/forms';
import { translocoTesting } from '../../../../testing/transloco-testing';
import en from '../../../../../public/i18n/ui/fr.json';
import { Field } from './field';

@Component({
  imports: [Field, ReactiveFormsModule],
  template: `<app-field label="Email" type="email" [formControl]="email" />`,
})
class FormHost {
  readonly email = new FormControl('ada@example.com');
}

@Component({
  imports: [Field],
  template: `<app-field
    label="Name"
    [(value)]="name"
    [hint]="hint()"
    [error]="error()"
    required
  />`,
})
class PlainHost {
  readonly name = signal('Ada');
  readonly hint = signal<string | undefined>('As on your passport');
  readonly error = signal<string | undefined>(undefined);
}

function type(input: HTMLInputElement, value: string): void {
  input.value = value;
  input.dispatchEvent(new Event('input'));
}

describe('Field', () => {
  beforeEach(() => {
    TestBed.configureTestingModule({ imports: translocoTesting({ 'en-GB': {}, 'ui/en-GB': en }) });
  });

  it('ties the label to the input', async () => {
    const fixture = TestBed.createComponent(PlainHost);
    await fixture.whenStable();
    const element = fixture.nativeElement as HTMLElement;
    const input = element.querySelector('input') as HTMLInputElement;

    expect(element.querySelector('label')?.htmlFor).toBe(input.id);
    expect(input.required).toBe(true);
    expect(element.querySelector('.field__required')?.textContent).toBe('*');
  });

  it('binds a plain value both ways', async () => {
    const fixture = TestBed.createComponent(PlainHost);
    await fixture.whenStable();
    const input = fixture.nativeElement.querySelector('input') as HTMLInputElement;

    expect(input.value).toBe('Ada');

    type(input, 'Grace');

    expect(fixture.componentInstance.name()).toBe('Grace');
  });

  it('describes the input by its hint, then by its error', async () => {
    const fixture = TestBed.createComponent(PlainHost);
    await fixture.whenStable();
    const element = fixture.nativeElement as HTMLElement;
    const input = element.querySelector('input') as HTMLInputElement;
    const hint = element.querySelector('.field__hint') as HTMLElement;

    expect(input.getAttribute('aria-describedby')).toBe(hint.id);
    expect(input.hasAttribute('aria-invalid')).toBe(false);

    fixture.componentInstance.error.set('Enter a name');
    await fixture.whenStable();
    const error = element.querySelector('.field__error') as HTMLElement;

    expect(error.textContent?.trim()).toBe('Enter a name');
    expect(input.getAttribute('aria-describedby')).toBe(`${hint.id} ${error.id}`);
    expect(input.getAttribute('aria-invalid')).toBe('true');
  });

  it('works with a FormControl', async () => {
    const fixture = TestBed.createComponent(FormHost);
    await fixture.whenStable();
    const control = fixture.componentInstance.email;
    const input = fixture.nativeElement.querySelector('input') as HTMLInputElement;

    expect(input.value).toBe('ada@example.com');
    expect(input.type).toBe('email');
    expect(fixture.nativeElement.querySelector('.field__required')).toBeNull();

    type(input, 'grace@example.com');
    input.dispatchEvent(new Event('blur'));

    expect(control.value).toBe('grace@example.com');
    expect(control.touched).toBe(true);

    control.setValue('alan@example.com');
    control.disable();
    await fixture.whenStable();

    expect(input.value).toBe('alan@example.com');
    expect(input.disabled).toBe(true);
  });
});

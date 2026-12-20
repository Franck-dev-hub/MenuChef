import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Button } from './button';

@Component({
  imports: [Button],
  template: `<app-button variant="danger" type="submit" [disabled]="true" label="Delete the recipe">
    Delete
  </app-button>`,
})
class Host {}

describe('Button', () => {
  function render() {
    const fixture = TestBed.createComponent(Host);
    fixture.detectChanges();

    return fixture.nativeElement.querySelector('button') as HTMLButtonElement;
  }

  it('renders a native button with its variant', () => {
    const button = render();

    expect(button.textContent?.trim()).toBe('Delete');
    expect(button.classList).toContain('button');
    expect(button.classList).toContain('button--danger');
  });

  it('passes the type, the disabled state and the accessible label through', () => {
    const button = render();

    expect(button.type).toBe('submit');
    expect(button.disabled).toBe(true);
    expect(button.getAttribute('aria-label')).toBe('Delete the recipe');
  });

  it('defaults to a primary button that submits nothing', () => {
    const fixture = TestBed.createComponent(Button);
    fixture.detectChanges();
    const button = fixture.nativeElement.querySelector('button') as HTMLButtonElement;

    expect(button.type).toBe('button');
    expect(button.classList).toContain('button--primary');
    expect(button.hasAttribute('aria-label')).toBe(false);
  });
});

import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Card } from './card';

@Component({
  imports: [Card],
  template: `<app-card heading="Pancakes" [level]="3" raised>
    <p>Twenty minutes.</p>
    <button cardFooter type="button">Cook</button>
  </app-card>`,
})
class FullHost {}

@Component({
  imports: [Card],
  template: `<app-card><p>Body only.</p></app-card>`,
})
class BareHost {}

describe('Card', () => {
  it('renders its heading at the given level, its body and its footer', () => {
    const fixture = TestBed.createComponent(FullHost);
    fixture.detectChanges();
    const element = fixture.nativeElement as HTMLElement;

    expect(element.querySelector('h3.card__heading')?.textContent?.trim()).toBe('Pancakes');
    expect(element.querySelector('.card__body')?.textContent?.trim()).toBe('Twenty minutes.');
    expect(element.querySelector('.card__footer button')).not.toBeNull();
    expect(element.querySelector('.card')?.classList).toContain('card--raised');
  });

  it('leaves out the heading when it has none, and keeps the footer empty', () => {
    const fixture = TestBed.createComponent(BareHost);
    fixture.detectChanges();
    const element = fixture.nativeElement as HTMLElement;

    expect(element.querySelector('.card__heading')).toBeNull();
    expect(element.querySelector('.card__footer')?.children.length).toBe(0);
  });
});

import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';
import { pagePattern } from './page-pattern';

@Component({ template: '' })
class Page {}

describe('pagePattern', () => {
  it.each([
    ['/fr', '/'],
    ['/fr/search', '/search'],
    ['/en-GB/recipes/42?tab=notes', '/recipes/:id'],
  ])('names %s %s', async (url, pattern) => {
    TestBed.configureTestingModule({
      providers: [
        provideRouter([
          {
            path: ':lang',
            children: [
              { path: '', pathMatch: 'full', component: Page },
              { path: 'search', component: Page },
              { path: 'recipes', children: [{ path: ':id', component: Page }] },
            ],
          },
        ]),
      ],
    });
    const router = TestBed.inject(Router);
    await router.navigateByUrl(url);

    expect(pagePattern(router.routerState.snapshot.root)).toBe(pattern);
  });
});

import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { LanguageService } from '../i18n/language.service';
import { languageInterceptor } from './language.interceptor';

describe('languageInterceptor', () => {
  function setUp() {
    TestBed.configureTestingModule({
      providers: [
        { provide: LanguageService, useValue: { language: signal('fr') } },
        provideHttpClient(withInterceptors([languageInterceptor])),
        provideHttpClientTesting(),
      ],
    });

    return { http: TestBed.inject(HttpClient), backend: TestBed.inject(HttpTestingController) };
  }

  it("sends the app's language to the API", () => {
    const { http, backend } = setUp();

    http.get('/api/auth/me').subscribe();

    expect(backend.expectOne('/api/auth/me').request.headers.get('Accept-Language')).toBe('fr');
  });

  it('leaves other hosts alone', () => {
    const { http, backend } = setUp();

    http.get('https://api.pwnedpasswords.com/range/ABCDE').subscribe();

    expect(
      backend
        .expectOne('https://api.pwnedpasswords.com/range/ABCDE')
        .request.headers.has('Accept-Language'),
    ).toBe(false);
  });
});

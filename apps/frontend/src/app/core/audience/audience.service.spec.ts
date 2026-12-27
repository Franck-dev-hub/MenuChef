import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { AudienceService } from './audience.service';

describe('AudienceService', () => {
  let audience: AudienceService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    audience = TestBed.inject(AudienceService);
    http = TestBed.inject(HttpTestingController);
  });

  it('tells whether the user already answered', async () => {
    const view = audience.view('recipes', '/search');
    const request = http.expectOne('/api/audience/features/recipes/view');
    request.flush({ answered: true });

    expect(request.request.body).toEqual({ page: '/search' });
    expect(await view).toBe(true);
  });

  it('measures nothing when the API refuses the view', async () => {
    const view = audience.view('recipes', '/search');
    http
      .expectOne('/api/audience/features/recipes/view')
      .flush(null, { status: 401, statusText: '' });

    expect(await view).toBeNull();
  });

  it('tells whether the answer was saved', async () => {
    const saved = audience.answer('recipes', '/search', false);
    const request = http.expectOne('/api/audience/features/recipes/answer');
    request.flush(null);
    expect(request.request.body).toEqual({ page: '/search', interested: false });
    expect(await saved).toBe(true);

    const lost = audience.answer('recipes', '/search', false);
    http
      .expectOne('/api/audience/features/recipes/answer')
      .flush(null, { status: 500, statusText: '' });
    expect(await lost).toBe(false);
  });

  it('takes an answer back', async () => {
    const undone = audience.undo('recipes');
    const request = http.expectOne('/api/audience/features/recipes/answer');
    request.flush(null);

    expect(request.request.method).toBe('DELETE');
    expect(await undone).toBe(true);
  });
});

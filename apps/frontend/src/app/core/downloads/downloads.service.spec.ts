import { TestBed } from '@angular/core/testing';
import { DownloadsService } from './downloads.service';

const LINUX = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/140.0';
const UBUNTU = 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0';
const DESKTOP = {
  '/downloads/desktop/manifest.json': {
    version: '1.2.0',
    files: { exe: 'app-x64.exe', appimage: 'app-x86_64.AppImage', deb: 'app-amd64.deb' },
  },
};

describe('DownloadsService', () => {
  const serve = (manifests: Record<string, unknown>) =>
    vi.spyOn(window, 'fetch').mockImplementation((input) => {
      const body = manifests[String(input)];

      return Promise.resolve(
        body === undefined
          ? new Response('<!doctype html>', { status: 200 })
          : new Response(JSON.stringify(body), { status: 200 }),
      );
    });

  beforeEach(() => vi.spyOn(navigator, 'userAgent', 'get').mockReturnValue(LINUX));
  afterEach(() => vi.restoreAllMocks());

  const start = async () => {
    const downloads = TestBed.inject(DownloadsService);
    await new Promise((resolve) => setTimeout(resolve));

    return downloads;
  };

  it('offers nothing while the site serves no manifest', async () => {
    serve({});
    const downloads = await start();

    expect(downloads.files()).toEqual([]);
    expect(downloads.best()).toBeUndefined();
  });

  it('lists every published installer and lets a Linux visitor pick the package', async () => {
    serve({
      ...DESKTOP,
      '/downloads/android/manifest.json': { version: '1.2.0', files: { apk: 'app.apk' } },
    });
    const downloads = await start();

    expect(downloads.files().map((file) => file.format)).toEqual(['exe', 'appimage', 'deb', 'apk']);
    expect(downloads.best()).toBeUndefined();
    expect(downloads.linuxChoices().map((file) => file.format)).toEqual(['appimage', 'deb']);
  });

  it('picks the package of a distribution the browser names', async () => {
    vi.spyOn(navigator, 'userAgent', 'get').mockReturnValue(UBUNTU);
    serve(DESKTOP);
    const downloads = await start();

    expect(downloads.best()).toEqual({ format: 'deb', url: '/downloads/desktop/app-amd64.deb' });
    expect(downloads.linuxChoices()).toEqual([]);
  });
});

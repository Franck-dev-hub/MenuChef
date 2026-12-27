import { DOCUMENT, Injectable, computed, inject, signal } from '@angular/core';
import { Device, detectDevice, detectLinuxPackage } from './device';

export type DownloadFormat = 'exe' | 'dmg' | 'appimage' | 'deb' | 'rpm' | 'pacman' | 'apk';

export interface Download {
  readonly format: DownloadFormat;
  readonly url: string;
}

interface Manifest {
  readonly version?: string;
  readonly files: Partial<Record<DownloadFormat, string>>;
}

const FOLDERS = {
  desktop: ['exe', 'appimage', 'deb', 'rpm', 'pacman'],
  macos: ['dmg'],
  android: ['apk'],
} as const;
const LINUX: readonly DownloadFormat[] = ['appimage', 'deb', 'rpm', 'pacman'];
const BEST: Record<Exclude<Device, 'linux'>, readonly DownloadFormat[]> = {
  windows: ['exe'],
  macos: ['dmg'],
  android: ['apk'],
  other: [],
};

/** The installers the site serves at /downloads/, published by the desktop and android options. */
@Injectable({ providedIn: 'root' })
export class DownloadsService {
  private readonly manifests = signal<Partial<Record<keyof typeof FOLDERS, Manifest>>>({});

  private readonly userAgent = inject(DOCUMENT).defaultView?.navigator.userAgent ?? '';

  readonly device = detectDevice(this.userAgent);
  readonly files = computed<readonly Download[]>(() =>
    (Object.keys(FOLDERS) as (keyof typeof FOLDERS)[]).flatMap((folder) =>
      FOLDERS[folder].flatMap((format) => {
        const name = this.manifests()[folder]?.files[format];

        return name ? [{ format, url: `/downloads/${folder}/${name}` }] : [];
      }),
    ),
  );
  /** The installer of the visitor's own device, when the site has one and can tell which. */
  readonly best = computed(() => {
    const linux = this.device === 'linux' ? detectLinuxPackage(this.userAgent) : null;
    const formats = this.device === 'linux' ? (linux ? [linux] : []) : BEST[this.device];

    return formats
      .map((format) => this.files().find((file) => file.format === format))
      .find(Boolean);
  });
  /** A Linux visitor whose distribution the browser hides picks the package. */
  readonly linuxChoices = computed(() =>
    this.device === 'linux' && !this.best()
      ? this.files().filter((file) => LINUX.includes(file.format))
      : [],
  );

  constructor() {
    for (const folder of Object.keys(FOLDERS) as (keyof typeof FOLDERS)[]) {
      void this.load(folder);
    }
  }

  // No folder answers 404, and the dev server's fallback an HTML page: both mean nothing yet.
  private async load(folder: keyof typeof FOLDERS): Promise<void> {
    try {
      const response = await fetch(`/downloads/${folder}/manifest.json`, { cache: 'no-store' });
      const body: unknown = response.ok ? await response.json() : null;
      if (isManifest(body)) {
        this.manifests.update((manifests) => ({ ...manifests, [folder]: body }));
      }
    } catch {
      // Nothing to offer.
    }
  }
}

function isManifest(body: unknown): body is Manifest {
  return (
    typeof body === 'object' && body !== null && 'files' in body && typeof body.files === 'object'
  );
}

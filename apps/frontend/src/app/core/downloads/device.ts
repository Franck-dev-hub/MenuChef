export type Device = 'windows' | 'macos' | 'linux' | 'android' | 'other';
export type LinuxPackage = 'deb' | 'rpm' | 'pacman';

const DISTRIBUTIONS: readonly [RegExp, LinuxPackage][] = [
  [/Ubuntu|Debian|Mint/i, 'deb'],
  [/Fedora|Red Hat|CentOS|Nobara/i, 'rpm'],
  [/Arch Linux|Manjaro/i, 'pacman'],
];

export function detectDevice(userAgent: string): Device {
  if (/Android/i.test(userAgent)) {
    return 'android';
  }
  if (/Windows/i.test(userAgent)) {
    return 'windows';
  }
  // An iPhone says "like Mac OS X" too: iOS gets no installer.
  if (/Macintosh/.test(userAgent) && !/iPhone|iPad/.test(userAgent)) {
    return 'macos';
  }

  return /Linux|X11/i.test(userAgent) && !/CrOS/.test(userAgent) ? 'linux' : 'other';
}

// Most browsers hide the distribution: some, such as Ubuntu's Firefox, still name it.
export function detectLinuxPackage(userAgent: string): LinuxPackage | null {
  return DISTRIBUTIONS.find(([pattern]) => pattern.test(userAgent))?.[1] ?? null;
}

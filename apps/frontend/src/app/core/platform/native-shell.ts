/**
 * What a desktop or Android build sets on window before the app starts, absent on the web.
 * The app embeds the web build, so it calls the deployed API and keeps its token in the OS vault.
 */
export interface NativeShell {
  readonly platform: 'desktop' | 'android';
  /** The deployed site, such as https://example.fr: the API answers on its /api. */
  readonly apiOrigin: string;
  /** The version of the installed app, such as 1.2.0. */
  readonly version: string;
  readToken(): Promise<string | null>;
  saveToken(token: string | null): Promise<void>;
  /** Absent from a build that never updates itself, such as the Play Store's. */
  readonly updates?: NativeUpdates;
}

export interface NativeUpdates {
  /** Called once a newer version is downloaded and ready to install. */
  onReady(listener: (version: string) => void): void;
  /** Restarts on the new version: Android asks the user to confirm first. */
  install(): Promise<void>;
  /** True when install() only opens the site, for the user to download the new version. */
  readonly downloadOnly?: boolean;
}

declare global {
  interface Window {
    nativeShell?: NativeShell;
  }
}

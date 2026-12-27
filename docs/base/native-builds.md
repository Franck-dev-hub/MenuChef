---
name: native-builds
description: "Desktop and Android builds: what they embed, how to try and ship them."
---

# Native builds

The desktop and Android builds embed the web app and call the prod API with a bearer token.\
`apps/desktop/` (Electron) and `apps/android/` (Capacitor) are thin shells: screens and logic stay
in `apps/frontend/`.

| Need | Command |
|---|---|
| Open the desktop app on the dev stack | `castor desktop:dev`, with `castor docker:up` running |
| Linux packages and the Windows installer | `castor desktop:build`, in `apps/desktop/release/` |
| Install a debug APK on a phone or emulator | `castor android:dev`, the device seen by `adb devices` |
| A signed APK and AAB | `castor android:build --app-version=1.2.0`, with the keystore variables set |
| Write the notes of a release | `castor changelog:new 1.2.0`, then fill `public/changelog/1.2.0.json` |
| Ship | the final tag `vX.Y.Z`: the workflows publish the builds to the prod site |

## Both

- The web app sees `window.nativeShell` (`core/platform/native-shell.ts`): code that differs in a
  native build reads `NativeSession.native`.
- The first build of each writes its `pnpm-lock.yaml`: commit it, the CI installs from it.
- Offline, a signed-in app opens on the account it last saw: only a 401 of the API signs it out.
  Each feature handles its own calls failing: the starter keeps no data offline.
- Matomo measures nothing in a native build: it has no `/matomo/` of its own.

## Downloads and updates

- The site serves the builds at `/downloads/desktop/` and `/downloads/android/`, each folder with a
  `manifest.json` that lists its files.
  The landing offers the file of the visitor's system, and "Coming soon" while there is none.
- Most browsers hide the Linux distribution: Linux visitors pick the package from a menu.
  A browser that names it, such as Ubuntu's Firefox, gets its package straight away.
- In dev, Caddy serves `apps/<desktop|android>/release/`: run a build to see the buttons.
- In prod, a final tag pushes the image `downloads-desktop:prod` (and `downloads-android:prod`):
  `pull-deploy.sh` copies its files into the site's `downloads` volume.
  The preprod serves none: the builds only run on a final tag.
- The macOS app is built by the prod server, a Mac, after it deploys a final tag: see
  [deployment](deployment.md).
  One universal `.dmg`, for Intel and Apple Silicon, served in `/downloads/macos/`.
- A running app checks the site, downloads a newer version in the background, then offers to
  restart on it.
  The desktop installs it on its own: deb, rpm and pacman ask for the user's password.
  The Mac app is not signed by Apple, so it cannot replace itself: it opens the site instead.
  Android asks the user to confirm, and to allow installs from the app the first time.
- The Play Store build has no updater: the store updates it. Its link goes in
  `features/landing/downloads.ts`.
- The notes of each release live in `apps/frontend/public/changelog/`, one file a version, kept
  for good.
  After an update the app shows the notes of every version since the last one opened.
  `castor lint` and the rc tag refuse a version without notes in every language.

## Desktop

- The page runs on `app://menuchef`, the origin the API's CORS list names.
- The token sits in the OS keyring, or in a file only the user can read on a desktop without one.
- `build/icon.png` is the project's own, 512 px: replace it with the app's logo.
- The Windows installer is not signed: SmartScreen warns on its first launch.
- The Mac app has an ad-hoc signature only: macOS refuses its first launch until the user allows it
  in System Settings > Privacy & Security. An Apple Developer ID removes that step.
- The updater reads `latest*.yml` next to the installers, so the AppImage downloads only what
  changed.

## Android

- The page runs on `https://localhost`. `native-shell.js` is loaded before Angular and keeps the
  token in the Android Keystore.
- `@capacitor/app` takes the back button through the history: without it, back closes the app.
- `android/` is generated on every build from `capacitor.config.ts`: it is not committed.
- `assets/icon-only.png` is the project's own, 1024 px: the build makes every icon size from it.
- The version code follows the version name: 1.2.3 gives 10203.
- `castor android:dev` maps the device's `localhost` to the host with `adb reverse`, in HTTP:
  only a debug build allows it. Run it again after replugging the phone.
- A signed build makes two apps: the APK of the site, which updates itself and so asks for
  `REQUEST_INSTALL_PACKAGES`, and the AAB of the Play Store, without that permission.
- The release keystore: see [manual-steps](manual-steps.md). The Play Store takes the AAB.
- Play App Signing re-signs the store app with Google's key, unless the release key is handed to it:
  without that, moving from the downloaded APK to the store app means uninstalling first.

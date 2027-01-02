const STRETCH_MS = 380;

/** A menu's marker lengthens as it leaves, then settles: `--marker-stretch` holds its longest scale. */
export function stretch(marker: HTMLElement): void {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }
  marker.animate(
    [{ scale: '1' }, { scale: 'var(--marker-stretch)', offset: 0.3 }, { scale: '1' }],
    { duration: STRETCH_MS, easing: 'ease-out' },
  );
}

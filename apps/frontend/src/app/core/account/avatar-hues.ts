/** The colours an account may pick for its avatar, on top of the accent. */
export const AVATAR_HUES = [
  'red',
  'orange',
  'amber',
  'green',
  'teal',
  'blue',
  'violet',
  'pink',
] as const;
export type AvatarHue = (typeof AVATAR_HUES)[number] | `#${string}`;

/** A colour of the account's own, as #rrggbb. */
export const isCustomHue = (hue: string | null | undefined): hue is `#${string}` =>
  /^#[0-9a-f]{6}$/i.test(hue ?? '');

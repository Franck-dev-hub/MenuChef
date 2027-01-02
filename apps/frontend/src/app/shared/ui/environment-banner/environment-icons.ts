import {
  IconApi,
  IconBug,
  IconChartBar,
  IconClipboardCopy,
  IconDatabase,
  IconDeviceDesktop,
  IconGitBranch,
  IconGitCommit,
  IconLink,
  IconMail,
  IconMoon,
  IconPalette,
  IconShieldLock,
  IconStack2,
  IconSun,
  IconTag,
  IconTool,
  IconUser,
  IconUserQuestion,
  TablerIcon,
} from '@tabler/icons-angular';
import { ThemeChoice } from '../../../core/theme/theme.service';

/** By the names of DevLinkIcon in the API. */
const LINK_ICONS: Readonly<Record<string, TablerIcon>> = {
  admin: IconShieldLock,
  api: IconApi,
  cache: IconStack2,
  database: IconDatabase,
  debug: IconBug,
  mail: IconMail,
  statistics: IconChartBar,
};

export const TOOLBAR_ICONS = {
  /** The same shield on the admin link and on the accounts that open it. */
  admin: IconShieldLock,
  branch: IconGitBranch,
  commit: IconGitCommit,
  profiler: IconBug,
  report: IconClipboardCopy,
  styleguide: IconPalette,
  tool: IconTool,
  user: IconUser,
  version: IconTag,
  visitor: IconUserQuestion,
};

export const THEME_ICONS: Readonly<Record<ThemeChoice, TablerIcon>> = {
  system: IconDeviceDesktop,
  light: IconSun,
  dark: IconMoon,
};

export function linkIcon(name: string): TablerIcon {
  return LINK_ICONS[name] ?? IconLink;
}

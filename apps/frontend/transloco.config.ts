import { TranslocoGlobalConfig } from '@jsverse/transloco-utils';

// Read by transloco-keys-manager in "castor lint:frontend".
const config: TranslocoGlobalConfig = {
  rootTranslationsPath: 'public/i18n/',
  langs: ['fr', 'en-GB'],
  keysManager: {
    input: ['src/app'],
    output: 'public/i18n',
    unflat: true,
  },
};

export default config;

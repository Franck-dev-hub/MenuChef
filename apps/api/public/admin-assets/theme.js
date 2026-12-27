// Runs before the first paint: the theme chosen in Settings, or the system's.
(() => {
  const dark = matchMedia('(prefers-color-scheme: dark)');
  const read = () => {
    try {
      return localStorage.getItem('admin.theme') ?? 'system';
    } catch {
      return 'system';
    }
  };
  const apply = () => {
    const theme = read();
    document.documentElement.dataset.theme = theme === 'system' ? (dark.matches ? 'dark' : 'light') : theme;
  };
  dark.addEventListener('change', apply);
  apply();
  window.adminTheme = {
    read,
    choose(theme) {
      localStorage.setItem('admin.theme', theme);
      apply();
    },
  };
})();

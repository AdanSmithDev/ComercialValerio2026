// Adaptación de ThemeManager de Metis para el login y el panel.
export class ThemeManager {
  constructor() {
    this.systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
    this.themeToggleButtons = document.querySelectorAll('[data-theme-toggle]');
    this.init();
  }

  init() {
    this.setTheme(this.getStoredTheme() || this.getPreferredTheme());

    this.themeToggleButtons.forEach(button => {
      button.addEventListener('click', () => this.toggleTheme());
    });

    this.systemTheme.addEventListener('change', () => {
      if (!this.getStoredTheme()) {
        this.setTheme(this.getPreferredTheme());
      }
    });

    window.addEventListener('storage', event => {
      if (event.key === 'theme') this.setTheme(this.getStoredTheme() || this.getPreferredTheme());
    });
  }

  getStoredTheme() {
    try {
      const theme = localStorage.getItem('theme') ?? localStorage.getItem('cv-color-scheme');
      return ['light', 'dark'].includes(theme) ? theme : null;
    } catch {
      return null;
    }
  }

  getPreferredTheme() {
    return this.systemTheme.matches ? 'dark' : 'light';
  }

  setTheme(theme) {
    document.documentElement.dataset.bsTheme = theme;
    this.currentTheme = theme;
    this.updateThemeIcons();
  }

  toggleTheme() {
    const theme = this.currentTheme === 'light' ? 'dark' : 'light';
    try {
      localStorage.setItem('theme', theme);
    } catch {
      // La preferencia se conserva en la página aunque no haya almacenamiento.
    }
    this.setTheme(theme);
  }

  updateThemeIcons() {
    const dark = this.currentTheme === 'dark';
    this.themeToggleButtons.forEach(button => {
      button.setAttribute('aria-label', dark ? 'Activar tema claro' : 'Activar tema oscuro');
      button.querySelector('.theme-icon-light').classList.toggle('d-none', dark);
      button.querySelector('.theme-icon-dark').classList.toggle('d-none', !dark);
    });
  }
}

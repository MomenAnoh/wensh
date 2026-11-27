// ==========================================================================
// Theme Manager - Handle dark/light mode switching
// ==========================================================================

export class ThemeManager {
  constructor() {
    this.storedTheme = this.getStoredTheme();
    this.currentTheme = this.storedTheme || this.getPreferredTheme();
    this.themeToggleButtons = [];
    this.init();
  }

  init() {
    // Set initial theme
    this.setTheme(this.currentTheme, Boolean(this.storedTheme));

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
      button.addEventListener('click', () => this.toggleTheme());
    });
    
    // Listen for system theme changes
    window.matchMedia('(prefers-color-scheme: dark)')
      .addEventListener('change', (e) => {
        if (!this.storedTheme) {
          this.setTheme(e.matches ? 'dark' : 'light', false);
        }
      });
  }

  getStoredTheme() {
    try {
      const theme = localStorage.getItem('theme');

      return ['light', 'dark'].includes(theme) ? theme : null;
    } catch {
      return null;
    }
  }

  getPreferredTheme() {
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  setTheme(theme, persist = true) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    if (persist) {
      try {
        localStorage.setItem('theme', theme);
        this.storedTheme = theme;
      } catch {
        // Keep the selected theme for this page view when storage is unavailable.
      }
    }
    this.currentTheme = theme;
    this.updateThemeIcons();
  }

  toggleTheme() {
    const newTheme = this.currentTheme === 'light' ? 'dark' : 'light';
    this.setTheme(newTheme);
  }

  updateThemeIcons() {
    const lightIcons = document.querySelectorAll('.theme-icon-light');
    const darkIcons = document.querySelectorAll('.theme-icon-dark');
    
    if (this.currentTheme === 'dark') {
      lightIcons.forEach(icon => icon.classList.add('d-none'));
      darkIcons.forEach(icon => icon.classList.remove('d-none'));
    } else {
      lightIcons.forEach(icon => icon.classList.remove('d-none'));
      darkIcons.forEach(icon => icon.classList.add('d-none'));
    }
  }

  getCurrentTheme() {
    return this.currentTheme;
  }
} 

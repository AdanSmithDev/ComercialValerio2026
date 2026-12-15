// ==========================================================================
// Sidebar Manager - Handle sidebar toggle and state
// Desktop: toggle between full and collapsed sidebar
// Mobile (<992px): toggle overlay sidebar with backdrop
// ==========================================================================

import { MOBILE_BREAKPOINT_PX, RESIZE_DEBOUNCE_MS } from '../utils/constants.js';

export class SidebarManager {
  constructor() {
    this.wrapper = document.getElementById('admin-wrapper');
    this.sidebar = document.getElementById('admin-sidebar');
    this.toggleButton = document.querySelector('[data-sidebar-toggle]');
    this.backdrop = document.querySelector('.sidebar-backdrop');

    if (!this.wrapper || !this.sidebar || !this.toggleButton) {
      console.warn('SidebarManager: Essential elements not found. Manager will be inactive.');
      return;
    }

    // Create backdrop if it doesn't exist in HTML
    if (!this.backdrop) {
      this.backdrop = document.createElement('div');
      this.backdrop.className = 'sidebar-backdrop';
      this.wrapper.appendChild(this.backdrop);
    }

    // Wire up ARIA on the toggle button
    if (this.sidebar.id) {
      this.toggleButton.setAttribute('aria-controls', this.sidebar.id);
    }

    this.init();
    this.bindEvents();
    this.syncAria();
  }

  syncAria() {
    const expanded = this.isMobile
      ? this.sidebar.classList.contains('show')
      : !this.wrapper.classList.contains('sidebar-collapsed');
    this.toggleButton.setAttribute('aria-expanded', String(expanded));
    this.sidebar.inert = this.isMobile && !expanded;
  }

  get isMobile() {
    return window.innerWidth < MOBILE_BREAKPOINT_PX;
  }

  init() {
    // Restore desktop collapsed state
    if (!this.isMobile) {
      const isCollapsed = this.isStoredCollapsed();
      if (isCollapsed) {
        this.wrapper.classList.add('sidebar-collapsed');
        this.toggleButton.classList.add('is-active');
      }
    }
  }

  bindEvents() {
    // Toggle button click
    this.toggleButton.addEventListener('click', () => this.toggle());

    // Close sidebar when backdrop is clicked
    this.backdrop.addEventListener('click', () => this.closeMobile());

    // Close mobile sidebar on Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && this.isMobile && this.sidebar.classList.contains('show')) {
        this.closeMobile();
      }
    });

    // Release the overlay when keyboard focus reaches the page behind it.
    document.addEventListener('focusin', (event) => {
      if (this.isMobile && this.sidebar.classList.contains('show')
        && !this.sidebar.contains(event.target) && event.target !== this.toggleButton) {
        this.closeMobile(false);
      }
    });

    // Handle window resize: clean up mobile state when switching to desktop
    let resizeTimer;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(() => this.handleResize(), RESIZE_DEBOUNCE_MS);
    });
  }

  toggle() {
    if (this.isMobile) {
      this.toggleMobile();
    } else {
      this.toggleDesktop();
    }
  }

  // --- Desktop behavior: collapse/expand sidebar ---
  toggleDesktop() {
    const isCurrentlyCollapsed = this.wrapper.classList.contains('sidebar-collapsed');
    if (isCurrentlyCollapsed) {
      this.expandDesktop();
    } else {
      this.collapseDesktop();
    }
  }

  collapseDesktop() {
    this.wrapper.classList.add('sidebar-collapsed');
    this.toggleButton.classList.add('is-active');
    this.storeCollapsed(true);
    this.syncAria();
  }

  expandDesktop() {
    this.wrapper.classList.remove('sidebar-collapsed');
    this.toggleButton.classList.remove('is-active');
    this.storeCollapsed(false);
    this.syncAria();
  }

  // --- Mobile behavior: overlay sidebar with backdrop ---
  toggleMobile() {
    if (this.sidebar.classList.contains('show')) {
      this.closeMobile();
    } else {
      this.openMobile();
    }
  }

  openMobile() {
    this.sidebar.classList.add('show');
    this.backdrop.classList.add('show');
    document.body.style.overflow = 'hidden'; // prevent background scroll
    this.syncAria();
    this.sidebar.querySelector('a[href]')?.focus();
  }

  closeMobile(restoreFocus = true) {
    this.sidebar.classList.remove('show');
    this.backdrop.classList.remove('show');
    document.body.style.overflow = '';
    this.syncAria();
    if (restoreFocus) this.toggleButton.focus();
  }

  isStoredCollapsed() {
    try {
      return localStorage.getItem('sidebar-collapsed') === 'true';
    } catch {
      return this.wrapper.classList.contains('sidebar-collapsed');
    }
  }

  storeCollapsed(collapsed) {
    try {
      localStorage.setItem('sidebar-collapsed', String(collapsed));
    } catch {
      // El menú sigue funcionando si el navegador bloquea el almacenamiento.
    }
  }

  // Clean up when crossing the mobile/desktop breakpoint
  handleResize() {
    if (!this.isMobile) {
      // Switched to desktop: remove mobile overlay state
      this.sidebar.classList.remove('show');
      this.backdrop.classList.remove('show');
      document.body.style.overflow = '';

      // Restore desktop collapsed state
      const isCollapsed = this.isStoredCollapsed();
      this.wrapper.classList.toggle('sidebar-collapsed', isCollapsed);
      this.toggleButton.classList.toggle('is-active', isCollapsed);
    } else {
      // Switched to mobile: ensure sidebar is hidden
      this.sidebar.classList.remove('show');
      this.backdrop.classList.remove('show');
      document.body.style.overflow = '';
    }
    this.syncAria();
  }
}

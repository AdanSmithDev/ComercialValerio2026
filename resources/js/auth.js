import '@fontsource-variable/inter';
import Alpine from 'alpinejs';
import { ThemeManager } from './metis/utils/theme-manager.js';

new ThemeManager();

// El estado del control de Metis mejora el formulario HTML enviado a Laravel.
Alpine.data('loginForm', () => ({
    showPassword: false,
    submitting: false,
    capsLock: false,

    togglePassword() {
        this.showPassword = !this.showPassword;
    },

    checkCapsLock(event) {
        this.capsLock = event.getModifierState('CapsLock');
    },
}));

Alpine.start();

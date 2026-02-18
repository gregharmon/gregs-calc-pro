import { createApp } from 'vue';
import './bootstrap';
import CalculatorApp from './components/CalculatorApp.vue';

// Single-root mount keeps the page app boot process explicit.
// Example: wanted mount target is "#app"; not wanted multiple competing mounts.
createApp(CalculatorApp).mount('#app');

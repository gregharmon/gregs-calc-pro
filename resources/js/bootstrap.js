import axios from 'axios';
window.axios = axios;

// Mark AJAX requests so Laravel can treat them as XMLHttpRequest calls.
// Example: wanted JSON-aware middleware behavior; not wanted full-page HTML redirect assumptions.
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

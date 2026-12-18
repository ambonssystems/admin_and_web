import { initAmbonsWebsite } from './website';
import { initAmbonsAdmin } from './admin';
import { initAmbonsMarketing } from './marketing';

document.addEventListener('DOMContentLoaded', () => {
    initAmbonsWebsite();
    initAmbonsAdmin();
    initAmbonsMarketing();
});

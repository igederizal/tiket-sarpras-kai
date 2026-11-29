import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.default.css';

import Alpine from 'alpinejs';
import './forms';
import { initScanner, extractAsetKey } from './scan';
import { watermarkFiles } from './watermark';

window.TomSelect = TomSelect;
window.Alpine = Alpine;
window.KAI = { initScanner, extractAsetKey, watermarkFiles };

Alpine.start();

if (document.querySelector('[data-kai-charts]')) {
    import('./charts').then((module) => {
        document.querySelectorAll('[data-kai-charts]').forEach((element) => module.default(element));
    });
}

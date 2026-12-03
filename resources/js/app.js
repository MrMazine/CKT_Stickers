import './bootstrap';

// Self-hosted Moroccan administrative fonts (100% offline / intranet-ready)
import '@fontsource/cairo/400.css';
import '@fontsource/cairo/600.css';
import '@fontsource/cairo/700.css';
import '@fontsource/cairo/800.css';
import '@fontsource/amiri/400.css';
import '@fontsource/amiri/700.css';

import Alpine from 'alpinejs';
import stickerDesigner from './designer';

window.Alpine = Alpine;
Alpine.data('stickerDesigner', stickerDesigner);

Alpine.start();

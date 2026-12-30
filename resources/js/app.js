import './bootstrap';
import * as fabric from 'fabric';

window.fabric = fabric;
window.dispatchEvent(new Event('fabric:ready'));

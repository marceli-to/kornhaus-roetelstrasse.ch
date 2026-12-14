import { createApp } from 'vue';
import Register from './Register.vue';

const el = document.getElementById('form-register');

if (el) {
	createApp(Register, {
		lookupsUrl: el.dataset.lookupsUrl,
		storeUrl: el.dataset.storeUrl,
	}).mount(el);
}

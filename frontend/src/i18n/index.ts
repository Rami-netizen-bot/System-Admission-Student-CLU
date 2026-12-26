import { createI18n } from 'vue-i18n';
import en from './locales/en';
import km from './locales/km';

const savedLang = (localStorage.getItem('clu_lang') || 'EN').toLowerCase();
const initialLocale = savedLang === 'km' ? 'km' : 'en';

const i18n = createI18n({
  legacy: false, // Required for Vue 3 <script setup>
  locale: initialLocale,
  fallbackLocale: 'en',
  messages: {
    en,
    km,
  },
});

export default i18n;
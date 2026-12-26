import { computed } from "vue";
import { createI18n, useI18n } from "vue-i18n";
import en from "./locales/en";
import km from "./locales/km";

const savedLang = (localStorage.getItem("clu_lang") || "EN").toUpperCase();
const initialLocale = savedLang === "KM" ? "km" : "en";

export const i18n = createI18n({
  legacy: false,
  locale: initialLocale,
  fallbackLocale: "en",
  messages: {
    en,
    km,
  },
});

export function useAppLang() {
  const { locale, t } = useI18n();

  const lang = computed<"EN" | "KM">({
    get: () => (locale.value === "km" ? "KM" : "EN"),
    set: (val) => {
      locale.value = val === "KM" ? "km" : "en";
      localStorage.setItem("clu_lang", val);
    },
  });

  const toggleLanguage = () => {
    lang.value = lang.value === "EN" ? "KM" : "EN";
  };

  return { lang, locale, t, toggleLanguage };
}

export default i18n;
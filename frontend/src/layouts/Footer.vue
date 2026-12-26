<script setup lang="ts">
import { inject, ref, type Ref } from "vue";
import logoUrl from "../assets/logo_clu.png";

const lang = inject<Ref<"EN" | "KM">>("lang", ref("EN"));
</script>

<template>
  <footer class="clu-footer">
    <div class="footer-inner">
      <!-- Column 1: Brand & Description -->
      <div class="footer-brand-col">
        <div class="brand-lockup">
          <div class="brand-emblem">
            <img :src="logoUrl" alt="Chenla University Logo" class="brand-logo" />
          </div>
          <div class="brand-titles">
            <div class="title-km">សាកលវិទ្យាល័យ ចេនឡា</div>
            <div class="title-en">CHENLA UNIVERSITY</div>
          </div>
        </div>

        <p class="brand-desc">
          {{
            lang === "EN"
              ? "Chenla - a leading university in Cambodia recognized for academic excellence, innovation, and producing graduates who are ready to lead in a changing world."
              : "សាកលវិទ្យាល័យ ចេនឡា ជាគ្រឹះស្ថានឧត្តមសិក្សាឈានមុខគេនៅកម្ពុជា ដែលត្រូវបានទទួលស្គាល់លើគុណភាពអប់រំ នវានុវត្តន៍ និងការបណ្តុះបណ្តាលធនធានមនុស្សប្រកបដោយសមត្ថភាព។"
          }}
        </p>
      </div>

      <!-- Column 2: Quick Links -->
      <div class="footer-col">
        <h3 class="col-heading">
          {{ lang === "EN" ? "QUICK LINKS" : "តំណភ្ជាប់រហ័ស" }}
        </h3>
        <ul class="link-list">
          <li>
            <router-link to="/student/courses">
              {{ lang === "EN" ? "Academic Programs" : "កម្មវិធីសិក្សា" }}
            </router-link>
          </li>
          <li>
            <router-link to="/student/courses">
              {{ lang === "EN" ? "News & Articles" : "ព័ត៌មាន និងអត្ថបទ" }}
            </router-link>
          </li>
          <li>
            <router-link to="/student/schedule">
              {{ lang === "EN" ? "FAQs" : "សំណួរញឹកញាប់" }}
            </router-link>
          </li>
          <li>
            <router-link to="/student/admission">
              {{ lang === "EN" ? "Our Team" : "ក្រុមការងាររបស់យើង" }}
            </router-link>
          </li>
          <li>
            <router-link to="/student/courses">
              {{ lang === "EN" ? "Study Clubs" : "ក្លឹបសិក្សា" }}
            </router-link>
          </li>
          <li>
            <router-link to="/student/application" class="apply-link">
              {{ lang === "EN" ? "Apply Now" : "ដាក់ពាក្យឥឡូវនេះ" }}
            </router-link>
          </li>
        </ul>
      </div>

      <!-- Column 3: Contact Us -->
      <div class="footer-col">
        <h3 class="col-heading">
          {{ lang === "EN" ? "CONTACT US" : "ទំនាក់ទំនងមកយើង" }}
        </h3>
        <div class="contact-list">
          <a href="tel:+85512535080">+855 12 535 080</a>
          <div class="contact-emails">
            <a href="mailto:info@clu.edu.kh">info@clu.edu.kh</a>
            <span>|</span>
            <a href="mailto:admission@clu.edu.kh">admission@clu.edu.kh</a>
          </div>
          <p class="contact-address">
            {{
              lang === "EN"
                ? "#10 street 146, Sangkat Veal Vong, Khan 7 Makara, Phnom Penh, Kingdom of Cambodia"
                : "ផ្ទះលេខ ១០ ផ្លូវ ១៤៦ សង្កាត់វាលវង់ ខណ្ឌ ៧ មករា រាជធានីភ្នំពេញ ព្រះរាជាណាចក្រកម្ពុជា"
            }}
          </p>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <span>
        © 2026 Chenla University. All rights reserved. · Powered by:
        <strong>KHITS</strong>
      </span>
    </div>
  </footer>
</template>

<style scoped>
.clu-footer {
  background: #17171a;
  color: #a1a1aa;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  font-family: "Inter", "Kantumruy Pro", system-ui, sans-serif;
}

.footer-inner {
  max-width: 1200px;
  margin: 0 auto;
  padding: 2.75rem 1.5rem 2.25rem;
  display: grid;
  grid-template-columns: 1.45fr 0.9fr 1.15fr;
  gap: 2.5rem;
}

.brand-lockup {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.brand-emblem {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.95);
  border: 2px solid rgba(240, 192, 90, 0.75);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  padding: 2px;
  flex-shrink: 0;
}

.brand-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 50%;
}

.brand-titles {
  line-height: 1.2;
}

.title-km {
  font-size: 0.96rem;
  font-weight: 700;
  color: #ffffff;
}

.title-en {
  font-size: 0.74rem;
  font-weight: 700;
  letter-spacing: 0.14em;
  color: #e4e4e7;
  margin-top: 2px;
}

.brand-desc {
  margin: 0;
  max-width: 390px;
  font-size: 0.82rem;
  line-height: 1.65;
  color: #a1a1aa;
}

.col-heading {
  margin: 0 0 1rem;
  font-size: 0.8rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  color: #ffffff;
  text-transform: uppercase;
}

.link-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.link-list a {
  font-size: 0.83rem;
  color: #a1a1aa;
  text-decoration: none;
  transition: color 0.15s;
}

.link-list a:hover {
  color: #ffffff;
}

.link-list a.apply-link {
  color: #c93748;
  font-weight: 700;
}

.link-list a.apply-link:hover {
  color: #e44f60;
}

.contact-list {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  font-size: 0.83rem;
}

.contact-list a {
  color: #a1a1aa;
  text-decoration: none;
  transition: color 0.15s;
}

.contact-list a:hover {
  color: #ffffff;
}

.contact-emails {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.contact-address {
  margin: 0;
  line-height: 1.6;
  color: #a1a1aa;
}

.footer-bottom {
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  padding: 1.15rem 1.5rem;
  text-align: center;
  font-size: 0.76rem;
  color: #71717a;
}

.footer-bottom strong {
  color: #d4d4d8;
  font-weight: 700;
}

@media (max-width: 900px) {
  .footer-inner {
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    padding: 2.25rem 1.25rem 1.75rem;
  }
  .footer-brand-col {
    grid-column: 1 / -1;
  }
}

@media (max-width: 680px) {
  .footer-inner {
    grid-template-columns: 1fr;
    gap: 1.75rem;
    padding: 2rem 1rem 1.5rem;
  }
  .footer-bottom {
    padding-bottom: calc(4.75rem + env(safe-area-inset-bottom, 0px));
  }
}
</style>
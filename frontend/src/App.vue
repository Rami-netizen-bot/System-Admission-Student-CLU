<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import PageLoader from './components/Ui/PageLoader.vue';

const router = useRouter();
const isLoading = ref(true);

let hideTimer = null;

// Show loader smoothly on route transitions
router.beforeEach(() => {
  clearTimeout(hideTimer);
  isLoading.value = true;
});

router.afterEach(() => {
  hideTimer = setTimeout(() => {
    isLoading.value = false;
  }, 320);
});

// Hide initial page reload screen once Vue finishes mounting
onMounted(() => {
  setTimeout(() => {
    isLoading.value = false;
  }, 550);
});
</script>

<template>
  <PageLoader :visible="isLoading" message="Loading Chenla University Portal..." />
  <router-view />
</template>
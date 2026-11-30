<script setup lang="ts">
import { useRouter } from 'vue-router';
const router = useRouter();
</script>

<template>
  <div>
    <h2>My Application</h2>
    <p>No application form data yet.</p>
    <button @click="router.push('/student/admission')">Check Admission Status</button>
  </div>
</template>
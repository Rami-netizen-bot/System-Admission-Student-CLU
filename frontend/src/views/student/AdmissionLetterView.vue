<script setup lang="ts">
import { useRouter } from 'vue-router';
const router = useRouter();
</script>

<template>
  <div>
    <button @click="router.push('/student/admission')">Back to Admission Status</button>
    <h2>Admission Letter & Student ID Card</h2>
    <p>No letter or student ID data yet.</p>
  </div>
</template>
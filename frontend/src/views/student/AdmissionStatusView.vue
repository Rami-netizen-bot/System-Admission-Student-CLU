<script setup lang="ts">
import { useRouter } from 'vue-router';
const router = useRouter();
</script>

<template>
  <div>
    <h2>Admission Status</h2>
    <p>No admission progress data yet.</p>
    <button @click="router.push('/student/letter')">View Admission Letter & Student ID</button>
  </div>
</template>
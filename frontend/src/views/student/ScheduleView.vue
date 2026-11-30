<script setup lang="ts">
import { useRouter } from 'vue-router';
const router = useRouter();
</script>

<template>
  <div>
    <h2>My Schedule</h2>
    <p>No schedule data yet.</p>
    <button @click="router.push('/student/courses')">Browse Courses</button>
  </div>
</template>
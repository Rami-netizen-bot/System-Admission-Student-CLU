<script setup lang="ts">
import { useRouter } from 'vue-router';
const router = useRouter();
</script>

<template>
  <div>
    <button @click="router.push('/student/courses')">Back to Courses</button>
    <h2>Course Detail</h2>
    <p>No course detail data yet.</p>
  </div>
</template>
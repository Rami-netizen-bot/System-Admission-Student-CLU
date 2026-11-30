<script setup lang="ts">
import { useRouter } from 'vue-router';
const router = useRouter();
</script>

<template>
  <div>
    <h2>My Enrollments</h2>
    <p>No enrolled courses yet.</p>
    <button @click="router.push('/student/courses')">Add a Course</button>
  </div>
</template>
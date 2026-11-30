<script setup lang="ts">
import { useRouter } from 'vue-router';
const router = useRouter();
</script>

<template>
  <div>
    <h2>Courses</h2>
    <p>No courses loaded yet.</p>
    <div>
      <button @click="router.push('/student/course-detail')">View Course Detail</button>
      <button @click="router.push('/student/enrollments')">Go to My Enrollments</button>
    </div>
  </div>
</template>
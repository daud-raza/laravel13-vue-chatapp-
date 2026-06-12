<template>
  <RouterView />
</template>

<script setup>
import { RouterView } from 'vue-router';
// Auth restoration is handled in app.js before mount, so the router guard
// always sees a hydrated session on refresh.
</script>

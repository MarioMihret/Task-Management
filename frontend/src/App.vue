<template>
  <div id="app">
    <router-view />
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { initializeEcho } from '@/services/echo'

const authStore = useAuthStore()

onMounted(async () => {
  // Check if user is authenticated on app mount
  const token = localStorage.getItem('token')
  if (token) {
    authStore.token = token
    try {
      await authStore.fetchUser()
      // Initialize Echo for real-time updates
      initializeEcho(token)
    } catch (error) {
      console.error('Failed to fetch user:', error)
      authStore.logout()
    }
  }
})
</script>

<style>
#app {
  min-height: 100vh;
  background-color: var(--color-white);
}
</style>

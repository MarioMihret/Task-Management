<template>
  <div class="auth-container">
    <div class="auth-card">
      <div class="auth-header">
        <h1>Welcome Back</h1>
        <p class="text-muted">Sign in to continue to your dashboard</p>
      </div>

      <form @submit.prevent="handleLogin" class="auth-form">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input
            v-model="form.email"
            type="email"
            class="form-input"
            placeholder="Enter your email"
            required
          />
        </div>

        <div class="form-group">
          <label class="form-label">Password</label>
          <input
            v-model="form.password"
            type="password"
            class="form-input"
            placeholder="Enter your password"
            required
          />
        </div>

        <div class="form-group">
          <label class="checkbox-label">
            <input v-model="rememberMe" type="checkbox" class="form-checkbox" />
            <span>Remember me</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary w-full" :disabled="loading">
          <span v-if="loading">Signing in...</span>
          <span v-else>Sign In</span>
        </button>
      </form>

      <div class="auth-footer">
        <p>Don't have an account? 
          <router-link to="/register" class="link">Sign up</router-link>
        </p>
      </div>
    </div>

    <div class="auth-sidebar">
      <div class="sidebar-content">
        <h2>Task Management System</h2>
        <p>Organize, track, and complete your tasks efficiently with our powerful management tools.</p>
        
        <div class="features">
          <div class="feature">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M9 11l3 3L22 4"></path>
              <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"></path>
            </svg>
            <div>
              <h4>Task Tracking</h4>
              <p>Create and manage tasks with priorities and deadlines</p>
            </div>
          </div>
          
          <div class="feature">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <div>
              <h4>Team Collaboration</h4>
              <p>Assign tasks and collaborate with team members</p>
            </div>
          </div>
          
          <div class="feature">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
            </svg>
            <div>
              <h4>Real-time Updates</h4>
              <p>Get instant notifications on task changes</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()

const form = ref({
  email: '',
  password: ''
})

const rememberMe = ref(false)
const loading = ref(false)

async function handleLogin() {
  loading.value = true
  try {
    await authStore.login(form.value)
  } catch (error) {
    console.error('Login error:', error)
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.auth-container {
  display: flex;
  min-height: 100vh;
}

.auth-card {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  padding: 2rem;
  background-color: var(--color-white);
}

.auth-header {
  text-align: center;
  margin-bottom: 2rem;
}

.auth-header h1 {
  font-size: 2rem;
  margin-bottom: 0.5rem;
}

.auth-form {
  width: 100%;
  max-width: 400px;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  cursor: pointer;
}

.auth-footer {
  margin-top: 2rem;
  text-align: center;
}

.link {
  color: var(--color-black);
  font-weight: 600;
  text-decoration: none;
  border-bottom: 2px solid var(--color-black);
}

.link:hover {
  opacity: 0.8;
}

.auth-sidebar {
  flex: 1;
  background-color: var(--color-black);
  color: var(--color-white);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
}

.sidebar-content {
  max-width: 400px;
}

.sidebar-content h2 {
  font-size: 2.5rem;
  margin-bottom: 1rem;
}

.sidebar-content > p {
  font-size: 1.125rem;
  margin-bottom: 3rem;
  opacity: 0.9;
}

.features {
  display: flex;
  flex-direction: column;
  gap: 2rem;
}

.feature {
  display: flex;
  gap: 1rem;
}

.feature svg {
  flex-shrink: 0;
  opacity: 0.9;
}

.feature h4 {
  font-size: 1rem;
  margin-bottom: 0.25rem;
}

.feature p {
  font-size: 0.875rem;
  opacity: 0.8;
  margin: 0;
}

@media (max-width: 768px) {
  .auth-sidebar {
    display: none;
  }
  
  .auth-card {
    padding: 1rem;
  }
}</style>

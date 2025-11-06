<template>
  <div class="auth-container">
    <div class="auth-card">
      <div class="auth-header">
        <h1>Create Account</h1>
        <p class="text-muted">Start managing your tasks efficiently</p>
      </div>

      <form @submit.prevent="handleRegister" class="auth-form">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input
            v-model="form.name"
            type="text"
            class="form-input"
            placeholder="Enter your name"
            required
          />
        </div>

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
            placeholder="Create a password"
            required
            minlength="6"
          />
        </div>

        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input
            v-model="form.password_confirmation"
            type="password"
            class="form-input"
            placeholder="Confirm your password"
            required
          />
        </div>

        <div class="form-group">
          <label class="checkbox-label">
            <input v-model="agreeToTerms" type="checkbox" class="form-checkbox" required />
            <span>I agree to the Terms and Conditions</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary w-full" :disabled="loading">
          <span v-if="loading">Creating Account...</span>
          <span v-else>Sign Up</span>
        </button>
      </form>

      <div class="auth-footer">
        <p>Already have an account? 
          <router-link to="/login" class="link">Sign in</router-link>
        </p>
      </div>
    </div>

    <div class="auth-sidebar">
      <div class="sidebar-content">
        <h2>Join Our Community</h2>
        <p>Get started with the most powerful task management system designed for teams and individuals.</p>
        
        <div class="stats">
          <div class="stat">
            <div class="stat-number">10K+</div>
            <div class="stat-label">Active Users</div>
          </div>
          <div class="stat">
            <div class="stat-number">50K+</div>
            <div class="stat-label">Tasks Completed</div>
          </div>
          <div class="stat">
            <div class="stat-number">99%</div>
            <div class="stat-label">Satisfaction</div>
          </div>
        </div>

        <div class="testimonial">
          <p>"This task management system has revolutionized how our team works. The real-time updates and intuitive interface make collaboration seamless."</p>
          <div class="author">
            <div class="author-avatar">JD</div>
            <div>
              <div class="author-name">Jane Doe</div>
              <div class="author-role">Project Manager</div>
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
import { useToast } from 'vue-toastification'

const authStore = useAuthStore()
const toast = useToast()

const form = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: ''
})

const agreeToTerms = ref(false)
const loading = ref(false)

async function handleRegister() {
  if (form.value.password !== form.value.password_confirmation) {
    toast.error('Passwords do not match')
    return
  }

  loading.value = true
  try {
    await authStore.register(form.value)
  } catch (error) {
    console.error('Registration error:', error)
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

.stats {
  display: flex;
  gap: 2rem;
  margin-bottom: 3rem;
  padding: 2rem 0;
  border-top: 1px solid rgba(255, 255, 255, 0.2);
  border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.stat {
  text-align: center;
}

.stat-number {
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 0.25rem;
}

.stat-label {
  font-size: 0.875rem;
  opacity: 0.8;
}

.testimonial {
  background-color: rgba(255, 255, 255, 0.1);
  padding: 1.5rem;
  border-radius: var(--radius-lg);
}

.testimonial p {
  font-style: italic;
  margin-bottom: 1rem;
  opacity: 0.9;
}

.author {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.author-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background-color: var(--color-white);
  color: var(--color-black);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
}

.author-name {
  font-weight: 600;
  font-size: 0.875rem;
}

.author-role {
  font-size: 0.75rem;
  opacity: 0.8;
}

@media (max-width: 768px) {
  .auth-sidebar {
    display: none;
  }
  
  .auth-card {
    padding: 1rem;
  }
}</style>

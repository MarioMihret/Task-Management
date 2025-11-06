<template>
  <div class="profile-page">
    <div class="profile-header">
      <h1>My Profile</h1>
      <p class="text-muted">Manage your account settings and preferences</p>
    </div>

    <div class="profile-content">
      <!-- Profile Card -->
      <div class="profile-card card">
        <div class="profile-avatar">
          <div class="avatar">
            {{ authStore.userName.charAt(0).toUpperCase() }}
          </div>
          <div class="avatar-info">
            <h2>{{ authStore.userName }}</h2>
            <p>{{ authStore.userEmail }}</p>
            <span class="badge badge-dark">{{ authStore.user?.role }}</span>
          </div>
        </div>
        
        <div class="profile-stats">
          <div class="stat">
            <div class="stat-value">{{ stats.total_tasks || 0 }}</div>
            <div class="stat-label">Total Tasks</div>
          </div>
          <div class="stat">
            <div class="stat-value">{{ stats.completed_tasks || 0 }}</div>
            <div class="stat-label">Completed</div>
          </div>
          <div class="stat">
            <div class="stat-value">{{ stats.assigned_tasks || 0 }}</div>
            <div class="stat-label">Assigned</div>
          </div>
          <div class="stat">
            <div class="stat-value">{{ stats.pending_tasks || 0 }}</div>
            <div class="stat-label">Pending</div>
          </div>
        </div>
      </div>

      <!-- Edit Profile Form -->
      <div class="profile-form card">
        <h3>Update Profile</h3>
        
        <form @submit.prevent="updateProfile" class="form">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input
              v-model="profileForm.name"
              type="text"
              class="form-input"
              placeholder="Enter your name"
            />
          </div>
          
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input
              v-model="profileForm.email"
              type="email"
              class="form-input"
              placeholder="Enter your email"
            />
          </div>
          
          <div class="form-actions">
            <button type="submit" class="btn btn-primary" :disabled="profileLoading">
              {{ profileLoading ? 'Updating...' : 'Update Profile' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Change Password Form -->
      <div class="password-form card">
        <h3>Change Password</h3>
        
        <form @submit.prevent="changePassword" class="form">
          <div class="form-group">
            <label class="form-label">Current Password</label>
            <input
              v-model="passwordForm.current_password"
              type="password"
              class="form-input"
              placeholder="Enter current password"
              required
            />
          </div>
          
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input
              v-model="passwordForm.password"
              type="password"
              class="form-input"
              placeholder="Enter new password"
              minlength="6"
              required
            />
          </div>
          
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input
              v-model="passwordForm.password_confirmation"
              type="password"
              class="form-input"
              placeholder="Confirm new password"
              required
            />
          </div>
          
          <div class="form-actions">
            <button type="submit" class="btn btn-primary" :disabled="passwordLoading">
              {{ passwordLoading ? 'Changing...' : 'Change Password' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Recent Activity -->
      <div class="activity-card card">
        <h3>Recent Activity</h3>
        
        <div class="activity-list">
          <div v-if="activities.length === 0" class="empty-state">
            <p>No recent activity</p>
          </div>
          
          <div v-else v-for="activity in activities" :key="activity.id" class="activity-item">
            <div class="activity-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
              </svg>
            </div>
            <div class="activity-content">
              <div class="activity-description">
                You {{ activity.description }}
                <strong v-if="activity.task">{{ activity.task.title }}</strong>
              </div>
              <div class="activity-time">{{ formatTime(activity.created_at) }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'
import axios from '@/services/axios'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'

dayjs.extend(relativeTime)

const authStore = useAuthStore()
const toast = useToast()

const stats = ref({})
const activities = ref([])
const profileLoading = ref(false)
const passwordLoading = ref(false)

const profileForm = reactive({
  name: authStore.userName,
  email: authStore.userEmail
})

const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: ''
})

onMounted(async () => {
  await fetchUserData()
  await fetchActivities()
})

async function fetchUserData() {
  try {
    const response = await axios.get('/api/auth/me')
    stats.value = response.data.stats
    profileForm.name = response.data.data.name
    profileForm.email = response.data.data.email
  } catch (error) {
    console.error('Failed to fetch user data:', error)
  }
}

async function fetchActivities() {
  try {
    const response = await axios.get('/api/activity-logs/my', {
      params: { per_page: 10 }
    })
    activities.value = response.data.data.data || []
  } catch (error) {
    console.error('Failed to fetch activities:', error)
  }
}

async function updateProfile() {
  profileLoading.value = true
  try {
    await authStore.updateProfile({
      name: profileForm.name,
      email: profileForm.email
    })
    toast.success('Profile updated successfully')
  } catch (error) {
    toast.error('Failed to update profile')
  } finally {
    profileLoading.value = false
  }
}

async function changePassword() {
  if (passwordForm.password !== passwordForm.password_confirmation) {
    toast.error('Passwords do not match')
    return
  }

  passwordLoading.value = true
  try {
    await authStore.updateProfile(passwordForm)
    toast.success('Password changed successfully')
    
    // Reset form
    passwordForm.current_password = ''
    passwordForm.password = ''
    passwordForm.password_confirmation = ''
  } catch (error) {
    toast.error('Failed to change password')
  } finally {
    passwordLoading.value = false
  }
}

function formatTime(date) {
  return dayjs(date).fromNow()
}
</script>

<style scoped>
.profile-page {
  max-width: 1200px;
  margin: 0 auto;
}

.profile-header {
  margin-bottom: 2rem;
}

.profile-header h1 {
  margin-bottom: 0.5rem;
}

.profile-content {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 2rem;
}

/* Profile Card */
.profile-card {
  grid-column: span 2;
}

.profile-avatar {
  display: flex;
  align-items: center;
  gap: 2rem;
  margin-bottom: 2rem;
  padding-bottom: 2rem;
  border-bottom: 1px solid var(--color-gray-200);
}

.avatar {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  background-color: var(--color-black);
  color: var(--color-white);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2.5rem;
  font-weight: 700;
}

.avatar-info h2 {
  margin: 0 0 0.5rem 0;
  font-size: 1.5rem;
}

.avatar-info p {
  margin: 0 0 0.5rem 0;
  color: var(--color-gray-600);
}

.profile-stats {
  display: flex;
  gap: 3rem;
}

.stat {
  text-align: center;
}

.stat-value {
  font-size: 2rem;
  font-weight: 700;
  color: var(--color-gray-900);
}

.stat-label {
  font-size: 0.875rem;
  color: var(--color-gray-600);
  margin-top: 0.25rem;
}

/* Forms */
.profile-form,
.password-form,
.activity-card {
  background-color: var(--color-white);
}

.profile-form h3,
.password-form h3,
.activity-card h3 {
  margin-bottom: 1.5rem;
  color: var(--color-gray-900);
}

.form-actions {
  margin-top: 1.5rem;
}

/* Activity */
.activity-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.activity-item {
  display: flex;
  gap: 1rem;
}

.activity-icon {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background-color: var(--color-gray-100);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.activity-content {
  flex: 1;
}

.activity-description {
  font-size: 0.875rem;
  color: var(--color-gray-700);
  margin-bottom: 0.25rem;
}

.activity-time {
  font-size: 0.75rem;
  color: var(--color-gray-500);
}

.empty-state {
  text-align: center;
  padding: 2rem;
  color: var(--color-gray-500);
}

/* Responsive */
@media (max-width: 768px) {
  .profile-content {
    grid-template-columns: 1fr;
  }
  
  .profile-card {
    grid-column: span 1;
  }
  
  .profile-avatar {
    flex-direction: column;
    text-align: center;
  }
  
  .profile-stats {
    justify-content: space-around;
  }
}</style>

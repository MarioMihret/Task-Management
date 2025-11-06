<template>
  <div class="users-page">
    <div class="users-header">
      <h1>Users Management</h1>
      <p class="text-muted">Manage system users and their permissions</p>
    </div>

    <!-- Search and Filters -->
    <div class="users-toolbar">
      <div class="search-box">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="11" cy="11" r="8"></circle>
          <path d="m21 21-4.35-4.35"></path>
        </svg>
        <input
          v-model="searchQuery"
          @input="handleSearch"
          type="text"
          placeholder="Search users..."
          class="search-input"
        />
      </div>
      
      <select v-model="filters.role" @change="fetchUsers" class="form-select">
        <option value="">All Roles</option>
        <option value="admin">Admin</option>
        <option value="user">User</option>
      </select>
      
      <select v-model="filters.is_active" @change="fetchUsers" class="form-select">
        <option value="">All Status</option>
        <option value="true">Active</option>
        <option value="false">Inactive</option>
      </select>
    </div>

    <!-- Users Table -->
    <div class="users-table card">
      <div v-if="loading" class="loading-state">
        <div class="spinner"></div>
        <p>Loading users...</p>
      </div>

      <div v-else-if="!users || users.length === 0" class="empty-state">
        <p>No users found</p>
        <button @click="fetchUsers" class="btn btn-primary" style="margin-top: 10px;">Refresh</button>
      </div>

      <table v-else>
        <thead>
          <tr>
            <th>User</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Tasks</th>
            <th>Joined</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="user in users" :key="user.id">
            <td>
              <div class="user-cell">
                <div class="user-avatar">
                  {{ user.name.charAt(0).toUpperCase() }}
                </div>
                <span>{{ user.name }}</span>
              </div>
            </td>
            <td>{{ user.email }}</td>
            <td>
              <span class="badge" :class="user.role === 'admin' ? 'badge-dark' : 'badge-light'">
                {{ user.role }}
              </span>
            </td>
            <td>
              <span class="badge" :class="user.is_active ? 'badge-status-completed' : 'badge-status-cancelled'">
                {{ user.is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td>{{ user.tasks_count || 0 }}</td>
            <td>{{ formatDate(user.created_at) }}</td>
            <td>
              <div class="actions">
                <button @click="viewUser(user)" class="btn btn-ghost btn-sm">
                  View
                </button>
                <button @click="editUser(user)" class="btn btn-ghost btn-sm">
                  Edit
                </button>
                <button 
                  v-if="user.id !== authStore.user?.id"
                  @click="toggleUserStatus(user)" 
                  class="btn btn-ghost btn-sm"
                >
                  {{ user.is_active ? 'Deactivate' : 'Activate' }}
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="pagination.last_page > 1" class="pagination">
        <button 
          @click="changePage(pagination.current_page - 1)"
          :disabled="pagination.current_page === 1"
          class="btn btn-ghost btn-sm"
        >
          Previous
        </button>
        <span class="page-info">
          Page {{ pagination.current_page }} of {{ pagination.last_page }}
        </span>
        <button 
          @click="changePage(pagination.current_page + 1)"
          :disabled="pagination.current_page === pagination.last_page"
          class="btn btn-ghost btn-sm"
        >
          Next
        </button>
      </div>
    </div>

    <!-- User Modal -->
    <div v-if="selectedUser" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h2>User Details</h2>
          <button @click="closeModal" class="btn btn-ghost btn-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>
        
        <div class="modal-body">
          <div class="user-profile">
            <div class="profile-avatar">
              {{ selectedUser.name.charAt(0).toUpperCase() }}
            </div>
            <div class="profile-info">
              <h3>{{ selectedUser.name }}</h3>
              <p>{{ selectedUser.email }}</p>
              <div class="profile-badges">
                <span class="badge" :class="selectedUser.role === 'admin' ? 'badge-dark' : 'badge-light'">
                  {{ selectedUser.role }}
                </span>
                <span class="badge" :class="selectedUser.is_active ? 'badge-status-completed' : 'badge-status-cancelled'">
                  {{ selectedUser.is_active ? 'Active' : 'Inactive' }}
                </span>
              </div>
            </div>
          </div>

          <div class="user-stats">
            <div class="stat">
              <div class="stat-label">Total Tasks</div>
              <div class="stat-value">{{ selectedUser.stats?.total_tasks || 0 }}</div>
            </div>
            <div class="stat">
              <div class="stat-label">Completed</div>
              <div class="stat-value">{{ selectedUser.stats?.completed_tasks || 0 }}</div>
            </div>
            <div class="stat">
              <div class="stat-label">Assigned</div>
              <div class="stat-value">{{ selectedUser.stats?.assigned_tasks || 0 }}</div>
            </div>
            <div class="stat">
              <div class="stat-label">Pending</div>
              <div class="stat-value">{{ selectedUser.stats?.pending_tasks || 0 }}</div>
            </div>
          </div>

          <div v-if="editMode" class="edit-form">
            <div class="form-group">
              <label class="form-label">Name</label>
              <input v-model="editForm.name" type="text" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input v-model="editForm.email" type="email" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Role</label>
              <select v-model="editForm.role" class="form-select">
                <option value="user">User</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="form-group">
              <label class="checkbox-label">
                <input v-model="editForm.is_active" type="checkbox" class="form-checkbox" />
                <span>Active</span>
              </label>
            </div>
            
            <div class="form-actions">
              <button @click="editMode = false" class="btn btn-secondary">Cancel</button>
              <button @click="saveUser" class="btn btn-primary" :disabled="saveLoading">
                {{ saveLoading ? 'Saving...' : 'Save Changes' }}
              </button>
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
import { debounce } from '@/utils/helpers'
import dayjs from 'dayjs'

const authStore = useAuthStore()
const toast = useToast()

const users = ref([])
const loading = ref(false)
const searchQuery = ref('')
const selectedUser = ref(null)
const editMode = ref(false)
const saveLoading = ref(false)

const filters = reactive({
  role: '',
  is_active: ''
})

const pagination = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 15
})

const editForm = reactive({
  name: '',
  email: '',
  role: '',
  is_active: true
})

onMounted(() => {
  fetchUsers()
})

async function fetchUsers() {
  loading.value = true
  
  try {
    const params = {
      page: pagination.current_page,
      per_page: pagination.per_page
    }
    
    // Add optional filters
    if (searchQuery.value) params.search = searchQuery.value
    if (filters.role) params.role = filters.role
    if (filters.is_active !== '') params.is_active = filters.is_active
    
    const response = await axios.get('/api/users', { params })
    
    // Handle the nested structure: response.data.data.data
    if (response.data?.success && response.data?.data) {
      const paginatedData = response.data.data
      
      if (paginatedData.data && Array.isArray(paginatedData.data)) {
        users.value = paginatedData.data
        pagination.current_page = paginatedData.current_page || 1
        pagination.last_page = paginatedData.last_page || 1
      } else {
        users.value = []
      }
    } else {
      users.value = []
    }
  } catch (error) {
    toast.error('Failed to fetch users')
    users.value = []
  } finally {
    loading.value = false
  }
}

const handleSearch = debounce(() => {
  pagination.current_page = 1
  fetchUsers()
}, 300)

function changePage(page) {
  if (page < 1 || page > pagination.last_page) return
  pagination.current_page = page
  fetchUsers()
}

async function viewUser(user) {
  try {
    const response = await axios.get(`/api/users/${user.id}`)
    selectedUser.value = response.data.data
    editMode.value = false
  } catch (error) {
    toast.error('Failed to fetch user details')
  }
}

function editUser(user) {
  selectedUser.value = user
  editForm.name = user.name
  editForm.email = user.email
  editForm.role = user.role
  editForm.is_active = user.is_active
  editMode.value = true
}

async function saveUser() {
  saveLoading.value = true
  try {
    const response = await axios.put(`/api/users/${selectedUser.value.id}`, editForm)
    const updatedUser = response.data.data
    
    // Update user in list
    const index = users.value.findIndex(u => u.id === updatedUser.id)
    if (index !== -1) {
      users.value[index] = updatedUser
    }
    
    selectedUser.value = updatedUser
    editMode.value = false
    toast.success('User updated successfully')
  } catch (error) {
    toast.error('Failed to update user')
  } finally {
    saveLoading.value = false
  }
}

async function toggleUserStatus(user) {
  const action = user.is_active ? 'deactivate' : 'activate'
  if (!confirm(`Are you sure you want to ${action} ${user.name}?`)) return
  
  try {
    await axios.put(`/api/users/${user.id}`, {
      is_active: !user.is_active
    })
    
    user.is_active = !user.is_active
    toast.success(`User ${action}d successfully`)
  } catch (error) {
    toast.error(`Failed to ${action} user`)
  }
}

function closeModal() {
  selectedUser.value = null
  editMode.value = false
}

function formatDate(date) {
  return dayjs(date).format('MMM DD, YYYY')
}
</script>

<style scoped>
.users-page {
  max-width: 1400px;
  margin: 0 auto;
}

.users-header {
  margin-bottom: 2rem;
}

.users-header h1 {
  margin-bottom: 0.5rem;
}

/* Toolbar */
.users-toolbar {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.search-box {
  position: relative;
  flex: 1;
  min-width: 200px;
}

.search-box svg {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--color-gray-400);
  pointer-events: none;
}

.search-input {
  padding-left: 2.5rem;
  width: 100%;
  height: 40px;
  border: 1px solid var(--color-gray-300);
  border-radius: var(--radius-md);
  font-size: 0.875rem;
  outline: none;
}

/* Table */
.users-table {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th {
  text-align: left;
  padding: 1rem;
  font-weight: 600;
  color: var(--color-gray-700);
  border-bottom: 1px solid var(--color-gray-200);
}

td {
  padding: 1rem;
  border-bottom: 1px solid var(--color-gray-100);
}

tr:last-child td {
  border-bottom: none;
}

.user-cell {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.user-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background-color: var(--color-black);
  color: var(--color-white);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.875rem;
  font-weight: 600;
}

.actions {
  display: flex;
  gap: 0.5rem;
}

/* Pagination */
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1rem;
  padding: 1rem;
  border-top: 1px solid var(--color-gray-200);
}

.page-info {
  font-size: 0.875rem;
  color: var(--color-gray-600);
}

/* Modal */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal {
  background-color: var(--color-white);
  border-radius: var(--radius-lg);
  width: 90%;
  max-width: 600px;
  max-height: 90vh;
  overflow-y: auto;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.5rem;
  border-bottom: 1px solid var(--color-gray-200);
}

.modal-header h2 {
  margin: 0;
}

.modal-body {
  padding: 1.5rem;
}

.user-profile {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.profile-avatar {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background-color: var(--color-black);
  color: var(--color-white);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  font-weight: 700;
}

.profile-info h3 {
  margin: 0 0 0.5rem;
}

.profile-info p {
  margin: 0 0 0.75rem;
  color: var(--color-gray-600);
}

.profile-badges {
  display: flex;
  gap: 0.5rem;
}

.user-stats {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1rem;
  padding: 1.5rem 0;
  border-top: 1px solid var(--color-gray-200);
  border-bottom: 1px solid var(--color-gray-200);
  margin-bottom: 1.5rem;
}

.stat {
  text-align: center;
}

.stat-label {
  font-size: 0.75rem;
  color: var(--color-gray-600);
  margin-bottom: 0.25rem;
}

.stat-value {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--color-gray-900);
}

.edit-form {
  padding-top: 1.5rem;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 1rem;
  margin-top: 1.5rem;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  cursor: pointer;
}

/* States */
.loading-state,
.empty-state {
  text-align: center;
  padding: 4rem 2rem;
  color: var(--color-gray-500);
}

/* Responsive */
@media (max-width: 768px) {
  .users-toolbar {
    flex-direction: column;
    align-items: stretch;
  }
  
  .search-box {
    width: 100%;
  }
  
  table {
    font-size: 0.875rem;
  }
  
  th, td {
    padding: 0.5rem;
  }
  
  .user-stats {
    grid-template-columns: repeat(2, 1fr);
  }
}</style>

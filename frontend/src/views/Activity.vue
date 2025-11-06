<template>
  <div class="activity-page">
    <div class="activity-header">
      <h1>Activity Log</h1>
      <p class="text-muted">Track all actions and changes in your workspace</p>
    </div>

    <div class="activity-filters card">
      <div class="filter-row">
        <div class="filter-group">
          <label class="filter-label">Action Type</label>
          <select v-model="filters.action" @change="fetchActivities" class="form-select">
            <option value="">All Actions</option>
            <option value="created">Created</option>
            <option value="updated">Updated</option>
            <option value="deleted">Deleted</option>
            <option value="status_changed">Status Changed</option>
            <option value="assigned">Assigned</option>
            <option value="commented">Commented</option>
          </select>
        </div>
        
        <div class="filter-group">
          <label class="filter-label">Date Range</label>
          <input
            v-model="filters.from_date"
            type="date"
            class="form-input"
            @change="fetchActivities"
          />
        </div>
        
        <div class="filter-group">
          <label class="filter-label">To</label>
          <input
            v-model="filters.to_date"
            type="date"
            class="form-input"
            @change="fetchActivities"
          />
        </div>
        
        <button @click="clearFilters" class="btn btn-secondary">
          Clear Filters
        </button>
      </div>
    </div>

    <div class="activity-timeline card">
      <div v-if="loading" class="loading-state">
        <div class="spinner"></div>
        <p>Loading activities...</p>
      </div>

      <div v-else-if="activities.length === 0" class="empty-state">
        <p>No activities found</p>
      </div>

      <div v-else class="timeline">
        <div v-for="(group, date) in groupedActivities" :key="date" class="timeline-group">
          <div class="timeline-date">{{ formatDate(date) }}</div>
          
          <div v-for="activity in group" :key="activity.id" class="timeline-item">
            <div class="timeline-marker"></div>
            <div class="timeline-content">
              <div class="timeline-header">
                <div class="timeline-user">
                  <div class="user-avatar">
                    {{ activity.user?.name?.charAt(0).toUpperCase() }}
                  </div>
                  <span class="user-name">{{ activity.user?.name }}</span>
                </div>
                <span class="timeline-time">{{ formatTime(activity.created_at) }}</span>
              </div>
              
              <div class="timeline-description">
                {{ getActivityDescription(activity) }}
                <router-link v-if="activity.task" :to="`/tasks/${activity.task.id}`" class="task-link">
                  {{ activity.task.title }}
                </router-link>
              </div>
              
              <div v-if="activity.new_values" class="timeline-changes">
                <div v-for="(value, key) in getChangedFields(activity)" :key="key" class="change-item">
                  <span class="change-field">{{ formatFieldName(key) }}:</span>
                  <span class="change-old" v-if="activity.old_values && activity.old_values[key]">
                    {{ formatValue(activity.old_values[key]) }}
                  </span>
                  <span class="change-arrow">→</span>
                  <span class="change-new">{{ formatValue(value) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="hasMore" class="load-more">
        <button @click="loadMore" class="btn btn-secondary" :disabled="loading">
          Load More
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import axios from '@/services/axios'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'

dayjs.extend(relativeTime)

const activities = ref([])
const loading = ref(false)
const page = ref(1)
const hasMore = ref(true)

const filters = reactive({
  action: '',
  from_date: '',
  to_date: ''
})

const groupedActivities = computed(() => {
  const groups = {}
  activities.value.forEach(activity => {
    const date = dayjs(activity.created_at).format('YYYY-MM-DD')
    if (!groups[date]) {
      groups[date] = []
    }
    groups[date].push(activity)
  })
  return groups
})

onMounted(() => {
  fetchActivities()
})

async function fetchActivities(reset = true) {
  if (reset) {
    page.value = 1
    activities.value = []
  }
  
  loading.value = true
  try {
    const response = await axios.get('/api/activity-logs/my', {
      params: {
        ...filters,
        page: page.value,
        per_page: 20
      }
    })
    
    const data = response.data.data
    activities.value = reset ? data.data : [...activities.value, ...data.data]
    hasMore.value = data.current_page < data.last_page
  } catch (error) {
    console.error('Failed to fetch activities:', error)
  } finally {
    loading.value = false
  }
}

function loadMore() {
  page.value++
  fetchActivities(false)
}

function clearFilters() {
  filters.action = ''
  filters.from_date = ''
  filters.to_date = ''
  fetchActivities()
}

function getActivityDescription(activity) {
  const descriptions = {
    created: 'created task',
    updated: 'updated task',
    deleted: 'deleted task',
    status_changed: 'changed status of',
    assigned: 'assigned task',
    commented: 'commented on'
  }
  return descriptions[activity.action] || activity.action
}

function getChangedFields(activity) {
  if (!activity.new_values || activity.action === 'created' || activity.action === 'deleted') {
    return {}
  }
  
  const ignoredFields = ['updated_at', 'created_at', 'id']
  const changes = {}
  
  Object.keys(activity.new_values).forEach(key => {
    if (!ignoredFields.includes(key)) {
      changes[key] = activity.new_values[key]
    }
  })
  
  return changes
}

function formatFieldName(field) {
  return field.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
}

function formatValue(value) {
  if (value === null || value === undefined) return 'None'
  if (typeof value === 'boolean') return value ? 'Yes' : 'No'
  if (Array.isArray(value)) return value.join(', ')
  return value.toString()
}

function formatDate(date) {
  const d = dayjs(date)
  const today = dayjs()
  const yesterday = dayjs().subtract(1, 'day')
  
  if (d.format('YYYY-MM-DD') === today.format('YYYY-MM-DD')) {
    return 'Today'
  }
  if (d.format('YYYY-MM-DD') === yesterday.format('YYYY-MM-DD')) {
    return 'Yesterday'
  }
  return d.format('MMMM D, YYYY')
}

function formatTime(date) {
  return dayjs(date).format('h:mm A')
}
</script>

<style scoped>
.activity-page {
  max-width: 1200px;
  margin: 0 auto;
}

.activity-header {
  margin-bottom: 2rem;
}

.activity-header h1 {
  margin-bottom: 0.5rem;
}

/* Filters */
.activity-filters {
  margin-bottom: 2rem;
}

.filter-row {
  display: flex;
  align-items: flex-end;
  gap: 1rem;
  flex-wrap: wrap;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.filter-label {
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--color-gray-700);
}

/* Timeline */
.timeline {
  position: relative;
  padding-left: 2rem;
}

.timeline::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 2px;
  background-color: var(--color-gray-200);
}

.timeline-group {
  margin-bottom: 2rem;
}

.timeline-date {
  font-weight: 600;
  color: var(--color-gray-900);
  margin-bottom: 1rem;
  position: relative;
  left: -2rem;
  background-color: var(--color-white);
  display: inline-block;
  padding-right: 1rem;
}

.timeline-item {
  position: relative;
  padding-bottom: 1.5rem;
}

.timeline-marker {
  position: absolute;
  left: -2.5rem;
  top: 0.5rem;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background-color: var(--color-black);
  border: 2px solid var(--color-white);
}

.timeline-content {
  background-color: var(--color-gray-50);
  padding: 1rem;
  border-radius: var(--radius-md);
  border: 1px solid var(--color-gray-200);
}

.timeline-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.5rem;
}

.timeline-user {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.user-avatar {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background-color: var(--color-black);
  color: var(--color-white);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  font-weight: 600;
}

.user-name {
  font-weight: 600;
  color: var(--color-gray-900);
  font-size: 0.875rem;
}

.timeline-time {
  font-size: 0.75rem;
  color: var(--color-gray-500);
}

.timeline-description {
  color: var(--color-gray-700);
  font-size: 0.875rem;
  margin-bottom: 0.5rem;
}

.task-link {
  color: var(--color-black);
  font-weight: 600;
  text-decoration: none;
  border-bottom: 1px solid var(--color-gray-400);
}

.task-link:hover {
  border-color: var(--color-black);
}

.timeline-changes {
  margin-top: 0.5rem;
  padding-top: 0.5rem;
  border-top: 1px solid var(--color-gray-200);
}

.change-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.75rem;
  margin-bottom: 0.25rem;
}

.change-field {
  font-weight: 600;
  color: var(--color-gray-700);
}

.change-old {
  color: var(--color-gray-500);
  text-decoration: line-through;
}

.change-arrow {
  color: var(--color-gray-400);
}

.change-new {
  color: var(--color-gray-900);
  font-weight: 500;
}

/* States */
.loading-state,
.empty-state {
  text-align: center;
  padding: 4rem 2rem;
  color: var(--color-gray-500);
}

.load-more {
  text-align: center;
  margin-top: 2rem;
}

/* Responsive */
@media (max-width: 768px) {
  .filter-row {
    flex-direction: column;
    align-items: stretch;
  }
  
  .filter-group {
    width: 100%;
  }
}</style>

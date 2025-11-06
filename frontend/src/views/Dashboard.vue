<template>
  <div class="dashboard">
    <!-- Welcome Section -->
    <div class="welcome-section">
      <div class="welcome-content">
        <h1 class="welcome-title">
          <span class="greeting">{{ greeting }},</span>
          <span class="username">{{ authStore.user?.name }}! 👋</span>
        </h1>
        <p class="welcome-subtitle">{{ motivationalMessage }}</p>
      </div>
      <div class="quick-actions">
        <button @click="showCreateTask = true" class="quick-action-btn primary">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="16"></line>
            <line x1="8" y1="12" x2="16" y2="12"></line>
          </svg>
          New Task
        </button>
        <button @click="router.push('/calendar')" class="quick-action-btn">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          Calendar
        </button>
      </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
      <div class="stat-card total-tasks">
        <div class="stat-background"></div>
        <div class="stat-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M9 11l3 3L22 4"></path>
            <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"></path>
          </svg>
        </div>
        <div class="stat-content">
          <div class="stat-value" :data-value="stats.total || 0">{{ animatedTotal }}</div>
          <div class="stat-label">Total Tasks</div>
          <div class="stat-trend" v-if="stats.trend_total">
            <span :class="['trend-indicator', stats.trend_total > 0 ? 'up' : 'down']">
              {{ stats.trend_total > 0 ? '↑' : '↓' }} {{ Math.abs(stats.trend_total) }}%
            </span>
            <span class="trend-label">vs last week</span>
          </div>
        </div>
      </div>

      <div class="stat-card in-progress">
        <div class="stat-background"></div>
        <div class="stat-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="12 6 12 12 16 14"></polyline>
          </svg>
        </div>
        <div class="stat-content">
          <div class="stat-value">{{ animatedInProgress }}</div>
          <div class="stat-label">In Progress</div>
          <div class="stat-progress">
            <div class="progress-bar">
              <div class="progress-fill" :style="{width: progressPercentage + '%'}"></div>
            </div>
            <span class="progress-text">{{ progressPercentage }}% of total</span>
          </div>
        </div>
      </div>

      <div class="stat-card completed">
        <div class="stat-background"></div>
        <div class="stat-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
        </div>
        <div class="stat-content">
          <div class="stat-value">{{ animatedCompleted }}</div>
          <div class="stat-label">Completed This Week</div>
          <div class="stat-sparkline">
            <svg width="100" height="30" class="sparkline-chart">
              <polyline
                fill="none"
                stroke="#10b981"
                stroke-width="2"
                :points="sparklinePoints"
              />
            </svg>
          </div>
        </div>
      </div>

      <div class="stat-card overdue" :class="{ 'pulse': stats.overdue > 0 }">
        <div class="stat-background"></div>
        <div class="stat-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
        </div>
        <div class="stat-content">
          <div class="stat-value">{{ animatedOverdue }}</div>
          <div class="stat-label">Overdue Tasks</div>
          <div class="stat-action" v-if="stats.overdue > 0">
            <button @click="router.push('/tasks?filter=overdue')" class="view-overdue-btn">
              View Overdue →
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="dashboard-content">
      <!-- Recent Tasks -->
      <div class="dashboard-section">
        <div class="section-header">
          <h2>Recent Tasks</h2>
          <router-link to="/tasks" class="btn btn-sm btn-outline">View All</router-link>
        </div>
        <div class="task-list">
          <div v-if="recentTasks.length === 0" class="empty-state">
            <p>No tasks yet. Create your first task!</p>
            <button @click="showCreateTask = true" class="btn btn-primary">Create Task</button>
          </div>
          <TaskCard v-else v-for="task in recentTasks" :key="task.id" :task="task" @click="viewTask(task.id)" />
        </div>
      </div>

      <!-- Urgent Tasks -->
      <div class="dashboard-section">
        <div class="section-header">
          <h2>Urgent Tasks</h2>
        </div>
        <div class="task-list">
          <div v-if="urgentTasks.length === 0" class="empty-state">
            <p>No urgent tasks at the moment</p>
          </div>
          <TaskCard v-else v-for="task in urgentTasks" :key="task.id" :task="task" @click="viewTask(task.id)" />
        </div>
      </div>

      <!-- Activity Timeline -->
      <div class="dashboard-section">
        <div class="section-header">
          <h2>Recent Activity</h2>
        </div>
        <div class="activity-timeline">
          <div v-if="activities.length === 0" class="empty-state">
            <p>No activity yet</p>
          </div>
          <div v-else v-for="activity in activities" :key="activity.id" class="activity-item">
            <div class="activity-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
              </svg>
            </div>
            <div class="activity-content">
              <div class="activity-description">
                <strong>{{ activity.user?.name }}</strong> {{ activity.description }}
              </div>
              <div class="activity-time">{{ formatTime(activity.created_at) }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Create Task Modal -->
    <TaskFormModal v-if="showCreateTask" @close="showCreateTask = false" @saved="onTaskCreated" />
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useTasksStore } from '@/stores/tasks'
import { useAuthStore } from '@/stores/auth'
import TaskCard from '@/components/TaskCard.vue'
import TaskFormModal from '@/components/TaskFormModal.vue'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'
import axios from '@/services/axios'

dayjs.extend(relativeTime)

const router = useRouter()
const tasksStore = useTasksStore()
const authStore = useAuthStore()

const stats = ref({})
const activities = ref([])
const showCreateTask = ref(false)

// Animated counters
const animatedTotal = ref(0)
const animatedInProgress = ref(0)
const animatedCompleted = ref(0)
const animatedOverdue = ref(0)

// Greeting based on time of day
const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 12) return 'Good morning'
  if (hour < 17) return 'Good afternoon'
  return 'Good evening'
})

// Motivational message based on stats
const motivationalMessage = computed(() => {
  if (stats.value.overdue > 0) {
    return `You have ${stats.value.overdue} overdue tasks. Let's tackle them!`
  }
  if (stats.value.by_status?.in_progress > 0) {
    return `${stats.value.by_status.in_progress} tasks in progress. Keep up the great work!`
  }
  if (stats.value.total === 0) {
    return 'Ready to start something new? Create your first task!'
  }
  return 'Here\'s your task overview for today.'
})

// Progress percentage
const progressPercentage = computed(() => {
  if (!stats.value.total) return 0
  const inProgress = stats.value.by_status?.in_progress || 0
  return Math.round((inProgress / stats.value.total) * 100)
})

// Sparkline points for completed tasks chart
const sparklinePoints = computed(() => {
  // Mock data for sparkline - replace with actual weekly data
  const data = [3, 5, 2, 8, 4, 7, stats.value.completed_this_week || 0]
  const max = Math.max(...data)
  const points = data.map((value, index) => {
    const x = (index / (data.length - 1)) * 100
    const y = 30 - ((value / max) * 25)
    return `${x},${y}`
  }).join(' ')
  return points
})

const recentTasks = computed(() => {
  return tasksStore.tasks.slice(0, 5)
})

const urgentTasks = computed(() => {
  return tasksStore.urgentTasks.slice(0, 3)
})

// Animate counter
function animateCounter(target, finalValue, duration = 1000) {
  const startValue = target.value
  const increment = (finalValue - startValue) / (duration / 16)
  const timer = setInterval(() => {
    target.value = Math.round(target.value + increment)
    if ((increment > 0 && target.value >= finalValue) || 
        (increment < 0 && target.value <= finalValue)) {
      target.value = finalValue
      clearInterval(timer)
    }
  }, 16)
}

// Watch for stats changes and animate counters
watch(() => stats.value.total, (newValue) => {
  animateCounter(animatedTotal, newValue || 0)
})

watch(() => stats.value.by_status?.in_progress, (newValue) => {
  animateCounter(animatedInProgress, newValue || 0)
})

watch(() => stats.value.completed_this_week, (newValue) => {
  animateCounter(animatedCompleted, newValue || 0)
})

watch(() => stats.value.overdue, (newValue) => {
  animateCounter(animatedOverdue, newValue || 0)
})

onMounted(async () => {
  await fetchDashboardData()
})

async function fetchDashboardData() {
  try {
    // Fetch tasks
    await tasksStore.fetchTasks({ per_page: 10 })
    
    // Fetch statistics
    const statsResponse = await tasksStore.fetchStatistics()
    stats.value = statsResponse
    
    // Fetch recent activities
    const activityResponse = await axios.get('/api/activity-logs/my', {
      params: { per_page: 10 }
    })
    activities.value = activityResponse.data.data.data || []
  } catch (error) {
    console.error('Failed to fetch dashboard data:', error)
  }
}

function viewTask(id) {
  router.push(`/tasks/${id}`)
}

function onTaskCreated(task) {
  showCreateTask.value = false
  tasksStore.fetchTasks()
  fetchDashboardData()
}

function formatTime(date) {
  return dayjs(date).fromNow()
}
</script>

<style scoped>
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(-20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.dashboard {
  max-width: 1400px;
  margin: 0 auto;
  animation: fadeInUp 0.6s ease;
}

/* Welcome Section */
.welcome-section {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: var(--radius-xl);
  padding: 2rem;
  margin-bottom: 2rem;
  color: white;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
  animation: slideIn 0.5s ease;
}

.welcome-content {
  flex: 1;
}

.welcome-title {
  margin: 0;
  font-size: 1.75rem;
  margin-bottom: 0.5rem;
}

.greeting {
  opacity: 0.9;
  font-weight: 400;
}

.username {
  font-weight: 700;
}

.welcome-subtitle {
  margin: 0;
  opacity: 0.95;
  font-size: 1rem;
}

.quick-actions {
  display: flex;
  gap: 1rem;
}

.quick-action-btn {
  background: rgba(255, 255, 255, 0.2);
  backdrop-filter: blur(10px);
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.3);
  padding: 0.75rem 1.25rem;
  border-radius: var(--radius-lg);
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  transition: all var(--transition-fast);
  cursor: pointer;
}

.quick-action-btn:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.quick-action-btn.primary {
  background: rgba(255, 255, 255, 0.9);
  color: #667eea;
}

.quick-action-btn.primary:hover {
  background: white;
}

/* Statistics Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.stat-card {
  background: white;
  border-radius: var(--radius-xl);
  padding: 1.5rem;
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  gap: 1.5rem;
  transition: all var(--transition-fast);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
  animation: fadeInUp 0.6s ease backwards;
}

.stat-card:nth-child(2) {
  animation-delay: 0.1s;
}

.stat-card:nth-child(3) {
  animation-delay: 0.2s;
}

.stat-card:nth-child(4) {
  animation-delay: 0.3s;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
}

.stat-background {
  position: absolute;
  top: 0;
  right: 0;
  width: 100px;
  height: 100px;
  opacity: 0.1;
  border-radius: 50%;
  transform: translate(30%, -30%);
}

.stat-card.total-tasks .stat-background {
  background: linear-gradient(135deg, #667eea, #764ba2);
}

.stat-card.total-tasks .stat-icon {
  background: linear-gradient(135deg, #667eea, #764ba2);
}

.stat-card.in-progress .stat-background {
  background: linear-gradient(135deg, #f093fb, #f5576c);
}

.stat-card.in-progress .stat-icon {
  background: linear-gradient(135deg, #f093fb, #f5576c);
}

.stat-card.completed .stat-background {
  background: linear-gradient(135deg, #4facfe, #00f2fe);
}

.stat-card.completed .stat-icon {
  background: linear-gradient(135deg, #4facfe, #00f2fe);
}

.stat-card.overdue .stat-background {
  background: linear-gradient(135deg, #fa709a, #fee140);
}

.stat-card.overdue .stat-icon {
  background: linear-gradient(135deg, #fa709a, #fee140);
}

.stat-card.overdue.pulse .stat-icon {
  animation: pulse 2s infinite;
}

.stat-icon {
  width: 64px;
  height: 64px;
  border-radius: var(--radius-lg);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.stat-content {
  flex: 1;
  z-index: 1;
}

.stat-value {
  font-size: 2.5rem;
  font-weight: 800;
  color: var(--color-gray-900);
  line-height: 1;
  margin-bottom: 0.5rem;
}

.stat-label {
  font-size: 0.875rem;
  color: var(--color-gray-600);
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-trend {
  margin-top: 0.75rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.875rem;
}

.trend-indicator {
  font-weight: 700;
  padding: 0.25rem 0.5rem;
  border-radius: var(--radius-sm);
}

.trend-indicator.up {
  color: #10b981;
  background: rgba(16, 185, 129, 0.1);
}

.trend-indicator.down {
  color: #ef4444;
  background: rgba(239, 68, 68, 0.1);
}

.trend-label {
  color: var(--color-gray-500);
}

.stat-progress {
  margin-top: 1rem;
}

.progress-bar {
  height: 6px;
  background: var(--color-gray-200);
  border-radius: 3px;
  overflow: hidden;
  margin-bottom: 0.5rem;
}

.progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #f093fb, #f5576c);
  border-radius: 3px;
  transition: width 1s ease;
}

.progress-text {
  font-size: 0.75rem;
  color: var(--color-gray-500);
}

.stat-sparkline {
  margin-top: 0.75rem;
}

.sparkline-chart {
  width: 100%;
  height: 30px;
}

.stat-action {
  margin-top: 1rem;
}

.view-overdue-btn {
  background: rgba(239, 68, 68, 0.1);
  color: #ef4444;
  border: 1px solid rgba(239, 68, 68, 0.2);
  padding: 0.375rem 0.75rem;
  border-radius: var(--radius-md);
  font-size: 0.875rem;
  font-weight: 500;
  cursor: pointer;
  transition: all var(--transition-fast);
}

.view-overdue-btn:hover {
  background: rgba(239, 68, 68, 0.2);
  transform: translateX(2px);
}

/* Dashboard Content */
.dashboard-content {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 2rem;
  animation: fadeInUp 0.8s ease 0.4s backwards;
}

.dashboard-section {
  background: white;
  border-radius: var(--radius-xl);
  padding: 1.75rem;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
  transition: all var(--transition-fast);
}

.dashboard-section:hover {
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.75rem;
  padding-bottom: 1rem;
  border-bottom: 2px solid var(--color-gray-100);
}

.section-header h2 {
  font-size: 1.375rem;
  font-weight: 700;
  color: var(--color-gray-900);
  margin: 0;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.section-header h2::before {
  content: '';
  width: 4px;
  height: 24px;
  background: linear-gradient(135deg, #667eea, #764ba2);
  border-radius: 2px;
}

.btn-outline {
  background: transparent;
  color: #667eea;
  border: 2px solid #667eea;
  padding: 0.5rem 1rem;
  border-radius: var(--radius-md);
  font-weight: 600;
  transition: all var(--transition-fast);
  text-decoration: none;
}

.btn-outline:hover {
  background: #667eea;
  color: white;
  transform: translateY(-2px);
}

.task-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.task-list > * {
  animation: slideIn 0.4s ease backwards;
}

.task-list > *:nth-child(2) {
  animation-delay: 0.1s;
}

.task-list > *:nth-child(3) {
  animation-delay: 0.2s;
}

.task-list > *:nth-child(4) {
  animation-delay: 0.3s;
}

.task-list > *:nth-child(5) {
  animation-delay: 0.4s;
}

/* Activity Timeline */
.activity-timeline {
  position: relative;
  padding-left: 1rem;
}

.activity-timeline::before {
  content: '';
  position: absolute;
  left: 16px;
  top: 8px;
  bottom: 8px;
  width: 2px;
  background: linear-gradient(180deg, #667eea 0%, transparent 100%);
  opacity: 0.2;
}

.activity-item {
  display: flex;
  gap: 1rem;
  padding: 0.75rem;
  border-radius: var(--radius-lg);
  transition: all var(--transition-fast);
  animation: slideIn 0.4s ease backwards;
  position: relative;
}

.activity-item:hover {
  background: var(--color-gray-50);
  transform: translateX(4px);
}

.activity-icon {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: linear-gradient(135deg, #667eea, #764ba2);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
  position: relative;
  z-index: 1;
}

.activity-content {
  flex: 1;
}

.activity-description {
  font-size: 0.9rem;
  color: var(--color-gray-800);
  margin-bottom: 0.375rem;
  line-height: 1.5;
}

.activity-description strong {
  color: var(--color-gray-900);
  font-weight: 600;
}

.activity-time {
  font-size: 0.8rem;
  color: var(--color-gray-500);
  font-style: italic;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 3rem 2rem;
  color: var(--color-gray-500);
  background: var(--color-gray-50);
  border-radius: var(--radius-lg);
  border: 2px dashed var(--color-gray-300);
}

.empty-state p {
  margin-bottom: 1.5rem;
  font-size: 1rem;
}

.empty-state .btn-primary {
  background: linear-gradient(135deg, #667eea, #764ba2);
  color: white;
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: var(--radius-md);
  font-weight: 600;
  cursor: pointer;
  transition: all var(--transition-fast);
  box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.empty-state .btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}

/* Responsive */
@media (max-width: 1200px) {
  .dashboard-content {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 768px) {
  .welcome-section {
    flex-direction: column;
    gap: 1.5rem;
    text-align: center;
  }

  .welcome-title {
    font-size: 1.5rem;
  }

  .quick-actions {
    width: 100%;
    justify-content: center;
  }

  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
  }

  .stat-card {
    padding: 1.25rem;
  }

  .stat-value {
    font-size: 2rem;
  }

  .dashboard-content {
    grid-template-columns: 1fr;
  }

  .dashboard-section {
    padding: 1.25rem;
  }
}

@media (max-width: 480px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }

  .quick-action-btn {
    padding: 0.625rem 1rem;
    font-size: 0.9rem;
  }

  .stat-icon {
    width: 56px;
    height: 56px;
  }
}</style>

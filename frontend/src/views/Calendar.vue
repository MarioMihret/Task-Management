<template>
  <div class="calendar-page">
    <div class="calendar-header">
      <div class="header-content">
        <div>
          <h1>
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="calendar-icon">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
              <circle cx="12" cy="15" r="1" fill="currentColor"></circle>
            </svg>
            Calendar
          </h1>
          <p class="text-muted">Organize your schedule and track deadlines</p>
        </div>
        <div class="header-stats">
          <div class="stat-card">
            <span class="stat-number">{{ todayTasksCount }}</span>
            <span class="stat-label">Today</span>
          </div>
          <div class="stat-card">
            <span class="stat-number">{{ weekTasksCount }}</span>
            <span class="stat-label">This Week</span>
          </div>
          <div class="stat-card">
            <span class="stat-number">{{ monthTasksCount }}</span>
            <span class="stat-label">This Month</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Calendar Controls -->
    <div class="calendar-controls">
      <div class="controls-left">
        <button @click="previousMonth" class="btn btn-nav">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="15 18 9 12 15 6"></polyline>
          </svg>
        </button>
        <button @click="goToToday" class="btn btn-today">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="12 6 12 12 16 14"></polyline>
          </svg>
          Today
        </button>
        <button @click="nextMonth" class="btn btn-nav">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="9 18 15 12 9 6"></polyline>
          </svg>
        </button>
      </div>
      
      <div class="current-month">
        <h2>{{ currentMonthYear }}</h2>
      </div>
      
      <div class="controls-right">
        <button @click="createTaskForDate(currentDate)" class="btn btn-create">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="16"></line>
            <line x1="8" y1="12" x2="16" y2="12"></line>
          </svg>
          New Task
        </button>
        <div class="view-switcher">
          <button 
            v-for="view in viewOptions" 
            :key="view"
            @click="viewType = view"
            :class="['btn', viewType === view ? 'btn-primary' : 'btn-ghost']"
          >
            {{ view }}
          </button>
        </div>
      </div>
    </div>
    <!-- Empty State -->
    <div v-if="!loading && tasksStore.tasks.length === 0" class="empty-state-card">
      <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" opacity="0.5">
        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
        <line x1="16" y1="2" x2="16" y2="6"></line>
        <line x1="8" y1="2" x2="8" y2="6"></line>
        <line x1="3" y1="10" x2="21" y2="10"></line>
      </svg>
      <h3>No tasks scheduled</h3>
      <p>Click on any date to create your first task</p>
      <button @click="createTaskForDate(currentDate)" class="btn btn-primary">
        Create First Task
      </button>
    </div>
    
    <!-- Calendar Grid -->
    <div v-else-if="viewType === 'Month'" class="calendar-grid">
      <!-- Weekday Headers -->
      <div class="weekday-header">
        <div v-for="day in weekDays" :key="day" class="weekday">
          {{ day }}
        </div>
      </div>
      
      <!-- Calendar Days -->
      <div class="calendar-days">
        <div 
          v-for="(day, index) in calendarDays" 
          :key="index"
          :class="['calendar-day', {
            'other-month': !day.isCurrentMonth,
            'today': day.isToday,
            'selected': day.isSelected,
            'has-tasks': day.tasks && day.tasks.length > 0,
            'past-date': day.isPast
          }]"
          @click="!day.isPast && selectDate(day)"
        >
          <div class="day-number">{{ day.date }}</div>
          
          <!-- Task indicators -->
          <div v-if="day.tasks && day.tasks.length > 0" class="day-tasks">
            <div 
              v-for="task in day.tasks.slice(0, 3)" 
              :key="task.id"
              class="task-indicator"
              :class="`priority-${task.priority}`"
              @click.stop="viewTask(task)"
              :title="task.title"
            >
              <span class="task-time" v-if="task.due_time">
                {{ formatTime(task.due_time) }}
              </span>
              <span class="task-title">{{ task.title }}</span>
            </div>
            <div v-if="day.tasks.length > 3" class="more-tasks">
              +{{ day.tasks.length - 3 }} more
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Week View -->
    <div v-else-if="viewType === 'Week'" class="week-view">
      <div class="week-grid">
        <div class="time-column">
          <div class="time-header"></div>
          <div v-for="hour in 24" :key="hour" class="time-slot">
            {{ formatHour(hour - 1) }}
          </div>
        </div>
        
        <div class="week-days">
          <div v-for="day in weekViewDays" :key="day.date" class="week-day-column">
            <div class="week-day-header" :class="{ 'today': day.isToday }">
              <div class="week-day-name">{{ day.dayName }}</div>
              <div class="week-day-date">{{ day.date }}</div>
            </div>
            <div class="week-day-tasks">
              <div v-for="hour in 24" :key="hour" class="hour-slot" 
                   @click="createTaskForDateTime(day.fullDate, hour - 1)"
                   :class="{ 'past-hour': isPastHour(day.fullDate, hour - 1) }">
                <div 
                  v-for="task in getTasksForHour(day.tasks, hour - 1)" 
                  :key="task.id"
                  class="week-task"
                  :class="`priority-${task.priority}`"
                  @click.stop="viewTask(task)"
                  :title="task.title"
                >
                  <span class="week-task-time">{{ formatHour(hour - 1) }}</span>
                  <span class="week-task-title">{{ task.title }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Task Details Modal -->
    <div v-if="selectedTask" class="task-modal-overlay" @click="closeTaskModal">
      <div class="task-modal" @click.stop>
        <div class="modal-header">
          <h3>Task Details</h3>
          <button @click="closeTaskModal" class="btn-close">×</button>
        </div>
        <div class="modal-body">
          <h4>{{ selectedTask.title }}</h4>
          <p class="task-description">{{ selectedTask.description || 'No description' }}</p>
          
          <div class="task-meta">
            <div class="meta-item">
              <strong>Status:</strong>
              <span :class="`badge badge-status-${selectedTask.status}`">
                {{ selectedTask.status }}
              </span>
            </div>
            <div class="meta-item">
              <strong>Priority:</strong>
              <span :class="`badge badge-priority-${selectedTask.priority}`">
                {{ selectedTask.priority }}
              </span>
            </div>
            <div class="meta-item">
              <strong>Due Date:</strong>
              <span>{{ formatDate(selectedTask.due_date) }}</span>
            </div>
            <div v-if="selectedTask.assigned_to" class="meta-item">
              <strong>Assigned to:</strong>
              <span>{{ selectedTask.assignedUser?.name || 'Unknown' }}</span>
            </div>
          </div>
          
          <div class="modal-actions">
            <button @click="editTask(selectedTask)" class="btn btn-primary">Edit Task</button>
            <button @click="deleteTask(selectedTask)" class="btn btn-danger">Delete Task</button>
            <button @click="closeTaskModal" class="btn btn-secondary">Close</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Create Task Modal -->
    <TaskFormModal 
      v-if="showTaskForm"
      :task="editingTask"
      @close="closeTaskForm"
      @saved="handleTaskSaved"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useTasksStore } from '@/stores/tasks'
import { useRouter } from 'vue-router'
import { useToast } from 'vue-toastification'
import TaskFormModal from '@/components/TaskFormModal.vue'
import dayjs from 'dayjs'

const tasksStore = useTasksStore()
const router = useRouter()
const toast = useToast()

// Calendar state - Set to November 6, 2025 (Thursday)
const currentDate = ref(dayjs('2025-11-06'))
const selectedDate = ref(null)
const viewType = ref('Month') // Month, Week
const viewOptions = ['Month', 'Week']
const selectedTask = ref(null)
const showTaskForm = ref(false)
const editingTask = ref(null)
const loading = ref(false)

// Week days
const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']

// Computed stats
const todayTasksCount = computed(() => {
  const today = dayjs('2025-11-06')
  return tasksStore.tasks.filter(t => 
    t.due_date && dayjs(t.due_date).isSame(today, 'day')
  ).length
})

const weekTasksCount = computed(() => {
  const today = dayjs('2025-11-06')
  const weekStart = today.startOf('week')
  const weekEnd = today.endOf('week')
  return tasksStore.tasks.filter(t => {
    if (!t.due_date) return false
    const taskDate = dayjs(t.due_date)
    return taskDate.isAfter(weekStart) && taskDate.isBefore(weekEnd)
  }).length
})

const monthTasksCount = computed(() => {
  const today = dayjs('2025-11-06')
  return tasksStore.tasks.filter(t => 
    t.due_date && dayjs(t.due_date).isSame(today, 'month')
  ).length
})

// Computed properties
const currentMonthYear = computed(() => {
  if (viewType.value === 'Week') {
    const startOfWeek = currentDate.value.startOf('week')
    const endOfWeek = currentDate.value.endOf('week')
    
    // If week spans two months, show both
    if (startOfWeek.month() !== endOfWeek.month()) {
      return `${startOfWeek.format('MMM D')} - ${endOfWeek.format('MMM D, YYYY')}`
    } else {
      return `${startOfWeek.format('MMM D')} - ${endOfWeek.format('D, YYYY')}`
    }
  } else {
    return currentDate.value.format('MMMM YYYY')
  }
})

const calendarDays = computed(() => {
  const days = []
  const startOfMonth = currentDate.value.startOf('month')
  const endOfMonth = currentDate.value.endOf('month')
  const startDate = startOfMonth.startOf('week')
  const endDate = endOfMonth.endOf('week')
  
  // Today is November 6, 2025
  const today = dayjs('2025-11-06')
  
  let date = startDate
  while (date.isBefore(endDate) || date.isSame(endDate)) {
    const dayTasks = tasksStore.tasks.filter(task => {
      if (!task.due_date) return false
      // Parse the date properly - handle both date string and datetime
      const taskDate = dayjs(task.due_date).format('YYYY-MM-DD')
      const currentDate = date.format('YYYY-MM-DD')
      return taskDate === currentDate
    })
    
    days.push({
      date: date.date(),
      fullDate: date,
      isCurrentMonth: date.month() === currentDate.value.month(),
      isToday: date.isSame(today, 'day'),
      isPast: date.isBefore(today, 'day'),
      isSelected: selectedDate.value && date.isSame(selectedDate.value, 'day'),
      tasks: dayTasks
    })
    date = date.add(1, 'day')
  }
  
  return days
})

const weekViewDays = computed(() => {
  const days = []
  const startOfWeek = currentDate.value.startOf('week')
  // Today is November 6, 2025
  const today = dayjs('2025-11-06')
  
  for (let i = 0; i < 7; i++) {
    const date = startOfWeek.add(i, 'day')
    const dayTasks = tasksStore.tasks.filter(task => {
      if (!task.due_date) return false
      return dayjs(task.due_date).format('YYYY-MM-DD') === date.format('YYYY-MM-DD')
    })
    
    days.push({
      date: date.date(),
      fullDate: date,
      dayName: date.format('ddd'),
      isToday: date.isSame(today, 'day'),
      tasks: dayTasks
    })
  }
  
  return days
})

// Methods
function previousMonth() {
  if (viewType.value === 'Week') {
    currentDate.value = currentDate.value.subtract(1, 'week')
  } else {
    currentDate.value = currentDate.value.subtract(1, 'month')
  }
}

function nextMonth() {
  if (viewType.value === 'Week') {
    currentDate.value = currentDate.value.add(1, 'week')
  } else {
    currentDate.value = currentDate.value.add(1, 'month')
  }
}

function goToToday() {
  // Today is November 6, 2025 (Thursday)
  currentDate.value = dayjs('2025-11-06')
  selectedDate.value = dayjs('2025-11-06')
}

function selectDate(day) {
  // Prevent selection of past dates
  if (day.isPast) {
    return
  }
  
  if (day.isCurrentMonth) {
    selectedDate.value = day.fullDate
    if (day.tasks && day.tasks.length === 1) {
      viewTask(day.tasks[0])
    } else if (day.tasks && day.tasks.length > 1) {
      // Show list of tasks for this day
      showTasksForDay(day)
    } else {
      // Create new task for this date (only for current and future dates)
      createTaskForDate(day.fullDate)
    }
  }
}

function viewTask(task) {
  selectedTask.value = task
}

function closeTaskModal() {
  selectedTask.value = null
}

function editTask(task) {
  // Ensure we have the full task object with ID
  editingTask.value = { ...task }
  showTaskForm.value = true
  closeTaskModal()
}

function closeTaskForm() {
  showTaskForm.value = false
  editingTask.value = null
}

async function handleTaskSaved(savedTask) {
  closeTaskForm()
  await tasksStore.fetchTasks({ all: true })
}

async function deleteTask(task) {
  if (!task || !task.id) {
    toast.error('Invalid task selected')
    return
  }
  
  if (confirm(`Are you sure you want to delete "${task.title}"?`)) {
    try {
      await tasksStore.deleteTask(task.id)
      toast.success('Task deleted successfully')
      closeTaskModal()
      await tasksStore.fetchTasks({ all: true })
    } catch (error) {
      console.error('Failed to delete task:', error)
      
      // Show more specific error message
      if (error.response) {
        if (error.response.status === 404) {
          toast.error('Task not found. It may have been already deleted.')
        } else if (error.response.status === 403) {
          toast.error('You are not authorized to delete this task')
        } else if (error.response.status === 500) {
          toast.error('Server error. Please try again later.')
        } else {
          toast.error(error.response.data?.message || 'Failed to delete task')
        }
      } else {
        toast.error('Network error. Please check your connection.')
      }
      
      // Refresh tasks list in case something changed
      await tasksStore.fetchTasks({ all: true })
      closeTaskModal()
    }
  }
}

function createTaskForDate(date) {
  // Set to null for new tasks (no ID)
  editingTask.value = null
  // Pass the date in a different way if needed, or create a default object
  const newTask = {
    title: '',
    description: '',
    due_date: date.format('YYYY-MM-DD'),
    status: 'todo',
    priority: 'medium'
  }
  editingTask.value = newTask
  showTaskForm.value = true
}

function showTasksForDay(day) {
  // Could implement a modal or sidebar to show all tasks for a specific day
  console.log('Tasks for', day.fullDate.format('YYYY-MM-DD'), day.tasks)
}

function formatTime(time) {
  if (!time) return ''
  return dayjs(`2000-01-01 ${time}`).format('h:mm A')
}

function formatHour(hour) {
  return dayjs().hour(hour).minute(0).format('h A')
}

function formatDate(date) {
  if (!date) return 'No due date'
  return dayjs(date).format('MMM D, YYYY')
}

function getTasksForHour(tasks, hour) {
  if (!tasks) return []
  return tasks.filter(task => {
    if (!task.due_time) return false
    const taskHour = parseInt(task.due_time.split(':')[0])
    return taskHour === hour
  })
}

function createTaskForDateTime(date, hour) {
  // Check if it's a past date/time
  if (isPastHour(date, hour)) return
  
  const newTask = {
    title: '',
    description: '',
    due_date: date.format('YYYY-MM-DD'),
    due_time: `${hour.toString().padStart(2, '0')}:00`,
    status: 'todo',
    priority: 'medium'
  }
  editingTask.value = newTask
  showTaskForm.value = true
}

function isPastHour(date, hour) {
  const today = dayjs('2025-11-06')
  const currentHour = today.hour()
  
  // If date is before today, it's past
  if (date.isBefore(today, 'day')) return true
  
  // If date is today, check the hour
  if (date.isSame(today, 'day')) {
    return hour < currentHour
  }
  
  return false
}

// Load tasks on mount
onMounted(async () => {
  // Ensure tasks are loaded
  await tasksStore.fetchTasks({ all: true })
  console.log('Calendar loaded, tasks count:', tasksStore.tasks.length)
  
  // Debug: Check tasks for today
  const todayTasks = tasksStore.tasks.filter(t => {
    if (!t.due_date) return false
    const taskDate = dayjs(t.due_date).format('YYYY-MM-DD')
    return taskDate === '2025-11-06'
  })
  console.log('Tasks for Nov 6, 2025:', todayTasks)
})
</script>

<style scoped>
.calendar-page {
  max-width: 1400px;
  margin: 0 auto;
  animation: fadeInUp 0.5s ease;
}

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

.calendar-header {
  margin-bottom: 2rem;
  background: linear-gradient(135deg, var(--color-primary-50), var(--color-primary-100));
  padding: 2rem;
  border-radius: var(--radius-xl);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.calendar-header h1 {
  margin-bottom: 0.5rem;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 2rem;
  background: linear-gradient(135deg, var(--color-primary), var(--color-primary-600));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.calendar-icon {
  color: var(--color-primary);
  animation: bounce 2s infinite;
}

@keyframes bounce {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-5px); }
}

.header-stats {
  display: flex;
  gap: 1.5rem;
}

.stat-card {
  background: white;
  padding: 1rem 1.5rem;
  border-radius: var(--radius-lg);
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
  display: flex;
  flex-direction: column;
  align-items: center;
  transition: all var(--transition-fast);
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
}

.stat-number {
  font-size: 1.75rem;
  font-weight: bold;
  color: var(--color-primary);
}

.stat-label {
  font-size: 0.875rem;
  color: var(--color-gray-600);
  margin-top: 0.25rem;
}

/* Empty State */
.empty-state-card {
  background: var(--color-white);
  border-radius: var(--radius-xl);
  padding: 3rem 2rem;
  text-align: center;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
  animation: fadeInUp 0.5s ease;
}

.empty-state-card svg {
  color: var(--color-gray-400);
  margin-bottom: 1.5rem;
}

.empty-state-card h3 {
  color: var(--color-gray-900);
  margin-bottom: 0.5rem;
  font-size: 1.5rem;
}

.empty-state-card p {
  color: var(--color-gray-600);
  margin-bottom: 2rem;
}

.empty-state-card .btn-primary {
  background: linear-gradient(135deg, var(--color-primary), var(--color-primary-600));
  color: white;
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: var(--radius-md);
  font-weight: 600;
  transition: all var(--transition-fast);
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.empty-state-card .btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

/* Calendar Controls */
.calendar-controls {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 2rem;
  padding: 1.25rem;
  background: var(--color-white);
  border: 1px solid var(--color-gray-200);
  border-radius: var(--radius-lg);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  transition: all var(--transition-fast);
}

.calendar-controls:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.btn-nav {
  background: var(--color-white);
  color: var(--color-gray-700) !important;
  border: 1px solid var(--color-gray-300);
  padding: 0.5rem 0.75rem;
  border-radius: var(--radius-md);
  display: inline-flex !important;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all var(--transition-fast);
  opacity: 1 !important;
  visibility: visible !important;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.btn-nav:hover {
  background: var(--color-gray-50);
  border-color: var(--color-gray-400);
  transform: translateY(-1px);
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.btn-nav svg {
  stroke: var(--color-gray-700) !important;
  opacity: 1 !important;
}

.btn-today {
  background: linear-gradient(135deg, #3B82F6, #2563EB) !important;
  color: white !important;
  border: none;
  padding: 0.625rem 1.25rem;
  border-radius: var(--radius-md);
  font-weight: 600;
  display: inline-flex !important;
  align-items: center;
  gap: 0.5rem;
  transition: all var(--transition-fast);
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  opacity: 1 !important;
  visibility: visible !important;
  cursor: pointer;
}

.btn-today svg {
  stroke: white !important;
  opacity: 1 !important;
}

.btn-today:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
  background: linear-gradient(135deg, #2563EB, #1D4ED8) !important;
}

.btn-create {
  background: linear-gradient(135deg, #10B981, #059669) !important;
  color: white !important;
  border: none;
  padding: 0.625rem 1.25rem;
  border-radius: var(--radius-md);
  font-weight: 600;
  display: inline-flex !important;
  align-items: center;
  gap: 0.5rem;
  transition: all var(--transition-fast);
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  opacity: 1 !important;
  visibility: visible !important;
  cursor: pointer;
}

.btn-create svg {
  stroke: white !important;
  opacity: 1 !important;
}

.btn-create:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
  background: linear-gradient(135deg, #059669, #047857) !important;
}

.controls-left,
.controls-right {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.current-month h2 {
  margin: 0;
  font-size: 1.75rem;
  font-weight: 700;
  background: linear-gradient(135deg, var(--color-gray-900), var(--color-gray-700));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.view-switcher {
  display: flex;
  gap: 0.25rem;
  background: var(--color-gray-100);
  padding: 0.25rem;
  border-radius: var(--radius-md);
  box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.1);
}

.view-switcher .btn {
  opacity: 1 !important;
  visibility: visible !important;
  display: inline-block !important;
  padding: 0.375rem 0.75rem;
  border-radius: var(--radius-sm);
  font-weight: 500;
  transition: all var(--transition-fast);
  cursor: pointer;
  border: none;
}

.view-switcher .btn-primary {
  background: linear-gradient(135deg, #3B82F6, #2563EB) !important;
  color: white !important;
}

.view-switcher .btn-ghost {
  background: transparent;
  color: var(--color-gray-600) !important;
}

.view-switcher .btn-ghost:hover {
  background: var(--color-gray-200);
  color: var(--color-gray-800) !important;
}

/* Calendar Grid */
.calendar-grid {
  background: var(--color-white);
  border: none;
  border-radius: var(--radius-xl);
  overflow: hidden;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
  animation: slideIn 0.4s ease;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: scale(0.95);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.weekday-header {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  background: linear-gradient(135deg, var(--color-primary-50), var(--color-primary-100));
  border-bottom: 2px solid var(--color-primary-200);
}

.weekday {
  padding: 1.25rem 1rem;
  text-align: center;
  font-weight: 700;
  color: var(--color-primary-700);
  font-size: 0.875rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.calendar-days {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  grid-auto-rows: minmax(120px, auto);
}

.calendar-day {
  border-right: 1px solid var(--color-gray-100);
  border-bottom: 1px solid var(--color-gray-100);
  padding: 0.75rem;
  cursor: pointer;
  transition: all var(--transition-fast);
  position: relative;
  background: var(--color-white);
  min-height: 120px;
}

.calendar-day:nth-child(7n) {
  border-right: none;
}

.calendar-day:hover:not(.past-date) {
  background: linear-gradient(135deg, var(--color-primary-50), var(--color-primary-100));
  transform: scale(1.02);
  z-index: 10;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.calendar-day.other-month {
  background: linear-gradient(135deg, var(--color-gray-50), var(--color-gray-100));
  color: var(--color-gray-400);
}

.calendar-day.today {
  background: linear-gradient(135deg, var(--color-primary-50), var(--color-primary-100));
  border: 2px solid var(--color-primary-300);
  box-shadow: inset 0 0 0 1px var(--color-primary-200);
}

.calendar-day.today .day-number {
  background: linear-gradient(135deg, var(--color-primary), var(--color-primary-600));
  color: white;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  box-shadow: 0 2px 8px rgba(var(--color-primary-rgb), 0.3);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.05); }
}

.calendar-day.selected {
  background: linear-gradient(135deg, var(--color-primary-100), var(--color-primary-200));
  border: 2px solid var(--color-primary-400);
}

.calendar-day.past-date {
  opacity: 0.4;
  background: var(--color-gray-50);
  cursor: not-allowed;
  filter: grayscale(0.5);
}

.calendar-day.past-date:hover {
  background: var(--color-gray-50);
  transform: none;
  box-shadow: none;
}

.day-number {
  font-weight: 700;
  margin-bottom: 0.75rem;
  font-size: 1.125rem;
  color: var(--color-gray-800);
}

.day-tasks {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.task-indicator {
  background: var(--color-white);
  border: 1px solid var(--color-gray-200);
  border-radius: var(--radius-md);
  padding: 0.375rem 0.625rem;
  font-size: 0.75rem;
  cursor: pointer;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  transition: all var(--transition-fast);
  position: relative;
  z-index: 1;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.task-indicator:hover {
  transform: translateX(3px) translateY(-1px);
  box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
}

.task-indicator.priority-high,
.task-indicator.priority-urgent {
  border-left: 4px solid var(--color-danger);
  background: linear-gradient(90deg, var(--color-danger-50), var(--color-white));
}

.task-indicator.priority-medium {
  border-left: 4px solid var(--color-warning);
  background: linear-gradient(90deg, var(--color-warning-50), var(--color-white));
}

.task-indicator.priority-low {
  border-left: 4px solid var(--color-success);
  background: linear-gradient(90deg, var(--color-success-50), var(--color-white));
}

.task-time {
  font-weight: 600;
  margin-right: 0.25rem;
  color: var(--color-gray-600);
}

.task-title {
  color: var(--color-gray-900);
}

.more-tasks {
  font-size: 0.75rem;
  color: var(--color-gray-500);
  font-style: italic;
  padding: 0.25rem 0.5rem;
}

/* Week View */
.week-view {
  background: var(--color-white);
  border: none;
  border-radius: var(--radius-xl);
  overflow: auto;
  max-height: 800px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
  animation: slideIn 0.4s ease;
}

.week-grid {
  display: flex;
  min-width: 800px;
}

.time-column {
  width: 80px;
  border-right: 1px solid var(--color-gray-200);
}

.time-header {
  height: 60px;
  border-bottom: 1px solid var(--color-gray-200);
}

.time-slot {
  height: 60px;
  padding: 0.5rem;
  text-align: right;
  font-size: 0.75rem;
  color: var(--color-gray-500);
  border-bottom: 1px solid var(--color-gray-100);
}

.week-days {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(7, 1fr);
}

.week-day-column {
  border-right: 1px solid var(--color-gray-100);
}

.week-day-column:last-child {
  border-right: none;
}

.week-day-header {
  height: 60px;
  padding: 0.75rem;
  text-align: center;
  border-bottom: 1px solid var(--color-gray-200);
  background: var(--color-gray-50);
}

.week-day-header.today {
  background: var(--color-primary-50);
}

.week-day-name {
  font-weight: 600;
  font-size: 0.875rem;
  color: var(--color-gray-700);
}

.week-day-date {
  font-size: 1.25rem;
  color: var(--color-gray-900);
}

.week-day-tasks {
  position: relative;
}

.hour-slot {
  height: 60px;
  border-bottom: 1px solid var(--color-gray-100);
  padding: 0.25rem;
  cursor: pointer;
  position: relative;
  transition: background-color var(--transition-fast);
}

.hour-slot:hover:not(.past-hour) {
  background-color: var(--color-gray-50);
}

.hour-slot.past-hour {
  background-color: var(--color-gray-50);
  opacity: 0.6;
  cursor: not-allowed;
}

.week-task {
  background: var(--color-white);
  border: 1px solid var(--color-gray-300);
  border-radius: var(--radius-sm);
  padding: 0.25rem 0.5rem;
  font-size: 0.75rem;
  cursor: pointer;
  margin-bottom: 0.125rem;
  overflow: hidden;
  display: flex;
  align-items: center;
  gap: 0.25rem;
  transition: all var(--transition-fast);
}

.week-task:hover {
  transform: translateX(2px);
  box-shadow: var(--shadow-sm);
}

.week-task.priority-high,
.week-task.priority-urgent {
  border-left: 3px solid var(--color-danger);
  background-color: var(--color-danger-50);
}

.week-task.priority-medium {
  border-left: 3px solid var(--color-warning);
  background-color: var(--color-warning-50);
}

.week-task.priority-low {
  border-left: 3px solid var(--color-success);
  background-color: var(--color-success-50);
}

.week-task-time {
  font-size: 0.65rem;
  color: var(--color-gray-600);
  display: none;
}

.week-task-title {
  flex: 1;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

/* Task Modal */
.task-modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.6);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.task-modal {
  background: var(--color-white);
  border-radius: var(--radius-xl);
  width: 90%;
  max-width: 500px;
  max-height: 80vh;
  overflow: auto;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  animation: slideUp 0.3s ease;
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.5rem;
  border-bottom: 1px solid var(--color-gray-200);
}

.modal-header h3 {
  margin: 0;
}

.btn-close {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
  color: var(--color-gray-500);
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: var(--radius-md);
  transition: all var(--transition-fast);
}

.btn-close:hover {
  background: var(--color-gray-100);
  color: var(--color-gray-900);
}

.modal-body {
  padding: 1.5rem;
}

.modal-body h4 {
  margin-top: 0;
  margin-bottom: 1rem;
  color: var(--color-gray-900);
}

.task-description {
  color: var(--color-gray-600);
  margin-bottom: 1.5rem;
  line-height: 1.6;
}

.task-meta {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  margin-bottom: 1.5rem;
  padding: 1rem;
  background: var(--color-gray-50);
  border-radius: var(--radius-md);
}

.meta-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.meta-item strong {
  min-width: 100px;
  color: var(--color-gray-700);
}

.modal-actions {
  display: flex;
  gap: 0.75rem;
  justify-content: flex-end;
  padding-top: 0.5rem;
}

.modal-actions .btn {
  opacity: 1 !important;
  visibility: visible !important;
}

.modal-actions .btn-primary {
  background: linear-gradient(135deg, #3B82F6, #2563EB) !important;
  color: white !important;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: var(--radius-md);
  font-weight: 500;
  transition: all var(--transition-fast);
  cursor: pointer;
}

.modal-actions .btn-primary:hover {
  background: linear-gradient(135deg, #2563EB, #1D4ED8) !important;
  transform: translateY(-1px);
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.modal-actions .btn-secondary {
  background: var(--color-gray-200) !important;
  color: var(--color-gray-700) !important;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: var(--radius-md);
  font-weight: 500;
  transition: all var(--transition-fast);
  cursor: pointer;
}

.modal-actions .btn-secondary:hover {
  background: var(--color-gray-300) !important;
  transform: translateY(-1px);
}

.btn-danger {
  background-color: #EF4444 !important;
  background: linear-gradient(135deg, #EF4444, #DC2626) !important;
  color: white !important;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: var(--radius-md);
  cursor: pointer;
  font-size: 0.875rem;
  font-weight: 500;
  transition: all var(--transition-fast);
  opacity: 1 !important;
  visibility: visible !important;
  display: inline-block !important;
}

.btn-danger:hover {
  background: linear-gradient(135deg, #DC2626, #B91C1C) !important;
  transform: translateY(-1px);
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* Responsive */
@media (max-width: 768px) {
  .calendar-header {
    padding: 1.5rem;
  }
  
  .header-content {
    flex-direction: column;
    gap: 1.5rem;
  }
  
  .header-stats {
    width: 100%;
    justify-content: space-between;
  }
  
  .stat-card {
    padding: 0.75rem 1rem;
  }
  
  .stat-number {
    font-size: 1.5rem;
  }
  
  .calendar-controls {
    flex-direction: column;
    gap: 1rem;
    padding: 1rem;
  }
  
  .controls-left,
  .controls-right {
    width: 100%;
    justify-content: space-between;
  }
  
  .current-month h2 {
    font-size: 1.5rem;
  }
  
  .btn-create {
    font-size: 0.875rem;
    padding: 0.375rem 0.75rem;
  }
  
  .calendar-day {
    min-height: 70px;
    padding: 0.5rem;
  }
  
  .day-number {
    font-size: 0.875rem;
  }
  
  .calendar-day .day-tasks {
    display: none;
  }
  
  .calendar-day.has-tasks::after {
    content: '';
    position: absolute;
    bottom: 0.25rem;
    left: 50%;
    transform: translateX(-50%);
    width: 8px;
    height: 8px;
    background: linear-gradient(135deg, var(--color-primary), var(--color-primary-600));
    border-radius: 50%;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
  }
  
  .week-view {
    display: none;
  }
  
  .view-switcher {
    display: none;
  }
}
</style>

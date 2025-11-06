<template>
  <div class="tasks-page">
    <!-- Toolbar -->
    <div class="toolbar">
      <div class="toolbar-left">
        <button @click="showCreateTask = true" class="btn btn-primary">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          New Task
        </button>
        
        <div class="view-switcher">
          <button 
            @click="viewMode = 'list'" 
            class="btn btn-ghost btn-icon"
            :class="{ active: viewMode === 'list' }"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="8" y1="6" x2="21" y2="6"></line>
              <line x1="8" y1="12" x2="21" y2="12"></line>
              <line x1="8" y1="18" x2="21" y2="18"></line>
              <line x1="3" y1="6" x2="3.01" y2="6"></line>
              <line x1="3" y1="12" x2="3.01" y2="12"></line>
              <line x1="3" y1="18" x2="3.01" y2="18"></line>
            </svg>
          </button>
          <button 
            @click="viewMode = 'board'" 
            class="btn btn-ghost btn-icon"
            :class="{ active: viewMode === 'board' }"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="3" width="7" height="7"></rect>
              <rect x="14" y="3" width="7" height="7"></rect>
              <rect x="14" y="14" width="7" height="7"></rect>
              <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
          </button>
        </div>
      </div>
      
      <div class="toolbar-right">
        <div class="search-box">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.35-4.35"></path>
          </svg>
          <input
            v-model="searchQuery"
            @input="handleSearch"
            type="text"
            placeholder="Search tasks..."
            class="search-input"
          />
        </div>
        
        <button @click="showFilters = !showFilters" class="btn btn-secondary">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
          </svg>
          Filters
        </button>
      </div>
    </div>
    
    <!-- Filters Panel -->
    <div v-if="showFilters" class="filters-panel">
      <div class="filter-group">
        <label class="filter-label">Status</label>
        <select v-model="filters.status" @change="applyFilters" class="form-select">
          <option value="">All</option>
          <option value="todo">To Do</option>
          <option value="in_progress">In Progress</option>
          <option value="review">Review</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>
      
      <div class="filter-group">
        <label class="filter-label">Priority</label>
        <select v-model="filters.priority" @change="applyFilters" class="form-select">
          <option value="">All</option>
          <option value="low">Low</option>
          <option value="medium">Medium</option>
          <option value="high">High</option>
          <option value="urgent">Urgent</option>
        </select>
      </div>
      
      <div class="filter-group">
        <label class="filter-label">Assigned To</label>
        <select v-model="filters.assigned_to" @change="applyFilters" class="form-select">
          <option value="">Anyone</option>
          <option value="me">Me</option>
          <option v-for="user in users" :key="user.id" :value="user.id">
            {{ user.name }}
          </option>
        </select>
      </div>
      
      <button @click="clearFilters" class="btn btn-ghost">
        Clear Filters
      </button>
    </div>
    
    <!-- Tasks View -->
    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <p>Loading tasks...</p>
    </div>
    
    <div v-else-if="viewMode === 'list'" class="tasks-list">
      <div v-if="tasks.length === 0" class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" opacity="0.3">
          <path d="M9 11l3 3L22 4"></path>
          <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"></path>
        </svg>
        <h3>No tasks found</h3>
        <p>Create your first task or adjust your filters</p>
      </div>
      
      <div v-else class="task-items">
        <TaskCard 
          v-for="task in tasks" 
          :key="task.id" 
          :task="task"
          @click="viewTask(task.id)"
        />
      </div>
    </div>
    
    <div v-else-if="viewMode === 'board'" class="tasks-board">
      <div class="board-column" v-for="status in boardStatuses" :key="status.value">
        <div class="column-header">
          <h3>{{ status.label }}</h3>
          <span class="column-count">{{ getTasksByStatus(status.value).length }}</span>
        </div>
        
        <draggable
          v-model="tasksByStatus[status.value]"
          group="tasks"
          @change="handleDragChange($event, status.value)"
          class="column-content"
          item-key="id"
        >
          <template #item="{ element }">
            <TaskCard 
              :task="element"
              @click="viewTask(element.id)"
            />
          </template>
        </draggable>
      </div>
    </div>
    
    <!-- Create/Edit Task Modal -->
    <TaskFormModal 
      v-if="showCreateTask" 
      :task="editingTask"
      @close="closeTaskForm"
      @saved="onTaskSaved"
    />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useTasksStore } from '@/stores/tasks'
import draggable from 'vuedraggable'
import TaskCard from '@/components/TaskCard.vue'
import TaskFormModal from '@/components/TaskFormModal.vue'
import axios from '@/services/axios'
import { debounce } from '@/utils/helpers'

const router = useRouter()
const tasksStore = useTasksStore()

const viewMode = ref('list')
const showFilters = ref(false)
const showCreateTask = ref(false)
const editingTask = ref(null)
const loading = ref(false)
const searchQuery = ref('')
const users = ref([])

const filters = reactive({
  status: '',
  priority: '',
  assigned_to: ''
})

const boardStatuses = [
  { value: 'todo', label: 'To Do' },
  { value: 'in_progress', label: 'In Progress' },
  { value: 'review', label: 'Review' },
  { value: 'completed', label: 'Completed' }
]

const tasks = computed(() => tasksStore.tasks)

const tasksByStatus = computed(() => {
  const grouped = {}
  boardStatuses.forEach(status => {
    grouped[status.value] = tasks.value.filter(t => t.status === status.value)
  })
  return grouped
})

onMounted(() => {
  fetchTasks()
  fetchUsers()
})

async function fetchTasks() {
  loading.value = true
  try {
    await tasksStore.fetchTasks({ all: true })
  } finally {
    loading.value = false
  }
}

async function fetchUsers() {
  try {
    const response = await axios.get('/api/users', { params: { all: true } })
    users.value = response.data.data
  } catch (error) {
    console.error('Failed to fetch users:', error)
  }
}

const handleSearch = debounce(() => {
  tasksStore.setFilter('search', searchQuery.value)
}, 300)

function applyFilters() {
  Object.keys(filters).forEach(key => {
    tasksStore.setFilter(key, filters[key])
  })
}

function clearFilters() {
  Object.keys(filters).forEach(key => {
    filters[key] = ''
  })
  searchQuery.value = ''
  tasksStore.clearFilters()
}

function getTasksByStatus(status) {
  return tasks.value.filter(t => t.status === status)
}

async function handleDragChange(event, newStatus) {
  if (event.added) {
    const task = event.added.element
    await tasksStore.updateTaskStatus(task.id, newStatus)
  }
}

function viewTask(id) {
  router.push(`/tasks/${id}`)
}

function closeTaskForm() {
  showCreateTask.value = false
  editingTask.value = null
}

async function onTaskSaved() {
  await fetchTasks()
}
</script>

<style scoped>
.tasks-page {
  max-width: 1400px;
  margin: 0 auto;
}

/* Toolbar */
.toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.toolbar-left,
.toolbar-right {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.view-switcher {
  display: flex;
  background-color: var(--color-gray-100);
  border-radius: var(--radius-md);
  padding: 0.25rem;
}

.view-switcher .btn.active {
  background-color: var(--color-white);
  box-shadow: var(--shadow-sm);
}

.search-box {
  position: relative;
  display: flex;
  align-items: center;
}

.search-box svg {
  position: absolute;
  left: 0.75rem;
  color: var(--color-gray-400);
  pointer-events: none;
}

.search-input {
  padding-left: 2.5rem;
  width: 300px;
  height: 40px;
  border: 1px solid var(--color-gray-300);
  border-radius: var(--radius-md);
  font-size: 0.875rem;
  transition: all var(--transition-fast);
  outline: none;
}

.search-input:focus {
  border-color: var(--color-black);
  box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.1);
}

/* Filters Panel */
.filters-panel {
  display: flex;
  align-items: flex-end;
  gap: 1rem;
  padding: 1.5rem;
  background-color: var(--color-white);
  border: 1px solid var(--color-gray-200);
  border-radius: var(--radius-lg);
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  min-width: 150px;
}

.filter-label {
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--color-gray-700);
}

/* Tasks List View */
.tasks-list {
  background-color: var(--color-white);
  border: 1px solid var(--color-gray-200);
  border-radius: var(--radius-lg);
  padding: 1.5rem;
}

.task-items {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

/* Tasks Board View */
.tasks-board {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 1.5rem;
}

.board-column {
  background-color: var(--color-white);
  border: 1px solid var(--color-gray-200);
  border-radius: var(--radius-lg);
  overflow: hidden;
}

.column-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1rem 1.5rem;
  background-color: var(--color-gray-50);
  border-bottom: 1px solid var(--color-gray-200);
}

.column-header h3 {
  font-size: 1rem;
  margin: 0;
  color: var(--color-gray-900);
}

.column-count {
  padding: 0.125rem 0.5rem;
  background-color: var(--color-gray-200);
  color: var(--color-gray-700);
  border-radius: var(--radius-full);
  font-size: 0.75rem;
  font-weight: 600;
}

.column-content {
  padding: 1rem;
  min-height: 200px;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

/* States */
.loading-state,
.empty-state {
  text-align: center;
  padding: 4rem 2rem;
  color: var(--color-gray-500);
}

.empty-state h3 {
  margin: 1rem 0 0.5rem;
  color: var(--color-gray-700);
}

/* Responsive */
@media (max-width: 768px) {
  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }
  
  .toolbar-left,
  .toolbar-right {
    width: 100%;
    justify-content: space-between;
  }
  
  .search-input {
    width: 100%;
  }
  
  .tasks-board {
    grid-template-columns: 1fr;
  }
}</style>

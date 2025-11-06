<template>
  <div class="modal-overlay" @click.self="$emit('close')">
    <div class="modal">
      <div class="modal-header">
        <h2>{{ task ? 'Edit Task' : 'Create New Task' }}</h2>
        <button @click="$emit('close')" class="btn btn-ghost btn-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>
      
      <form @submit.prevent="handleSubmit" class="modal-body">
        <div class="form-group">
          <label class="form-label">Title *</label>
          <input
            v-model="form.title"
            type="text"
            class="form-input"
            placeholder="Enter task title"
            required
          />
        </div>
        
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea
            v-model="form.description"
            class="form-textarea"
            placeholder="Enter task description"
            rows="4"
          ></textarea>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Status</label>
            <select v-model="form.status" class="form-select">
              <option value="todo">To Do</option>
              <option value="in_progress">In Progress</option>
              <option value="review">Review</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
          
          <div class="form-group">
            <label class="form-label">Priority</label>
            <select v-model="form.priority" class="form-select">
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
              <option value="urgent">Urgent</option>
            </select>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Assign To</label>
            <select v-model="form.assigned_to" class="form-select">
              <option value="">Unassigned</option>
              <option v-for="user in users" :key="user.id" :value="user.id">
                {{ user.name }}
              </option>
            </select>
          </div>
          
          <div class="form-group">
            <label class="form-label">Due Date</label>
            <input 
              v-model="form.due_date" 
              type="date" 
              class="form-input"
              :min="today"
            />
          </div>
          
          <div class="form-group">
            <label class="form-label">Due Time (Optional)</label>
            <input 
              v-model="form.due_time" 
              type="time" 
              class="form-input"
            />
          </div>
        </div>
        
        <div class="form-group">
          <label class="form-label">Tags</label>
          <div class="tags-input">
            <div class="tag-list">
              <span v-for="(tag, index) in form.tags" :key="index" class="tag">
                {{ tag }}
                <button @click.prevent="removeTag(index)" type="button" class="tag-remove">
                  ×
                </button>
              </span>
            </div>
            <input
              v-model="newTag"
              @keydown.enter.prevent="addTag"
              type="text"
              class="form-input"
              placeholder="Add a tag and press Enter"
            />
          </div>
        </div>
        
        <div class="modal-footer">
          <button type="button" @click="$emit('close')" class="btn btn-secondary">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="loading">
            {{ loading ? 'Saving...' : (task ? 'Update Task' : 'Create Task') }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed, watch } from 'vue'
import { useTasksStore } from '@/stores/tasks'
import { useToast } from 'vue-toastification'
import axios from '@/services/axios'
import dayjs from 'dayjs'

const props = defineProps({
  task: {
    type: Object,
    default: null
  }
})

const emit = defineEmits(['close', 'saved'])

const tasksStore = useTasksStore()
const toast = useToast()

const loading = ref(false)
const users = ref([])
const newTag = ref('')

const form = reactive({
  title: props.task?.title || '',
  description: props.task?.description || '',
  status: props.task?.status || 'todo',
  priority: props.task?.priority || 'medium',
  assigned_to: props.task?.assigned_to || '',
  due_date: props.task?.due_date ? dayjs(props.task.due_date).format('YYYY-MM-DD') : '',
  due_time: props.task?.due_time || '',
  tags: props.task?.tags || []
})

// Watch for prop changes and update form
watch(() => props.task, (newTask) => {
  if (newTask) {
    form.title = newTask.title || ''
    form.description = newTask.description || ''
    form.status = newTask.status || 'todo'
    form.priority = newTask.priority || 'medium'
    form.assigned_to = newTask.assigned_to || ''
    form.due_date = newTask.due_date ? dayjs(newTask.due_date).format('YYYY-MM-DD') : ''
    form.due_time = newTask.due_time || ''
    form.tags = newTask.tags || []
  }
}, { immediate: true })

// Today is November 6, 2025 - minimum date for tasks
const today = computed(() => '2025-11-06')

onMounted(async () => {
  await fetchUsers()
})

async function fetchUsers() {
  try {
    const response = await axios.get('/api/users', { params: { all: true } })
    users.value = response.data.data
  } catch (error) {
    console.error('Failed to fetch users:', error)
  }
}

function addTag() {
  if (newTag.value.trim() && !form.tags.includes(newTag.value.trim())) {
    form.tags.push(newTag.value.trim())
    newTag.value = ''
  }
}

function removeTag(index) {
  form.tags.splice(index, 1)
}

async function handleSubmit() {
  loading.value = true
  try {
    const taskData = { ...form }
    if (!taskData.assigned_to) {
      delete taskData.assigned_to
    }
    if (!taskData.due_date) {
      delete taskData.due_date
      delete taskData.due_time // Remove time if no date
    }
    if (!taskData.due_time) {
      delete taskData.due_time
    }
    // Clean up empty tags array
    if (taskData.tags && taskData.tags.length === 0) {
      taskData.tags = null
    }
    
    let savedTask
    if (props.task && props.task.id) {
      // Updating existing task
      savedTask = await tasksStore.updateTask(props.task.id, taskData)
    } else {
      // Creating new task
      savedTask = await tasksStore.createTask(taskData)
    }
    
    emit('saved', savedTask)
    emit('close')
    toast.success(props.task && props.task.id ? 'Task updated successfully' : 'Task created successfully')
  } catch (error) {
    console.error('Failed to save task:', error)
    const errorMessage = error.response?.data?.message || 'Failed to save task. Please try again.'
    toast.error(errorMessage)
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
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
  animation: fadeIn var(--transition-fast);
}

.modal {
  background-color: var(--color-white);
  border-radius: var(--radius-lg);
  width: 90%;
  max-width: 600px;
  max-height: 90vh;
  overflow-y: auto;
  animation: slideUp var(--transition-normal);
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
  font-size: 1.5rem;
}

.modal-body {
  padding: 1.5rem;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.tags-input {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.tag {
  display: inline-flex;
  align-items: center;
  padding: 0.25rem 0.5rem;
  background-color: var(--color-gray-900);
  color: var(--color-white);
  border-radius: var(--radius-sm);
  font-size: 0.875rem;
}

.tag-remove {
  margin-left: 0.25rem;
  background: none;
  border: none;
  color: var(--color-white);
  cursor: pointer;
  font-size: 1.25rem;
  line-height: 1;
  opacity: 0.7;
}

.tag-remove:hover {
  opacity: 1;
}

.modal-footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 1rem;
  padding: 1.5rem;
  border-top: 1px solid var(--color-gray-200);
  margin-top: 1rem;
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes slideUp {
  from {
    transform: translateY(20px);
    opacity: 0;
  }
  to {
    transform: translateY(0);
    opacity: 1;
  }
}

@media (max-width: 768px) {
  .modal {
    width: 95%;
    max-height: 95vh;
  }
  
  .form-row {
    grid-template-columns: 1fr;
  }
}</style>

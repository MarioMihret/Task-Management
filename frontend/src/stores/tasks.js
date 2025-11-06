import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import axios from '@/services/axios'
import { useToast } from 'vue-toastification'

const toast = useToast()

export const useTasksStore = defineStore('tasks', () => {
  // State
  const tasks = ref([])
  const currentTask = ref(null)
  const loading = ref(false)
  const filters = ref({
    status: '',
    priority: '',
    assigned_to: '',
    search: '',
    sort_by: 'created_at',
    sort_order: 'desc'
  })
  const statistics = ref(null)

  // Getters
  const todoTasks = computed(() => tasks.value.filter(t => t.status === 'todo'))
  const inProgressTasks = computed(() => tasks.value.filter(t => t.status === 'in_progress'))
  const reviewTasks = computed(() => tasks.value.filter(t => t.status === 'review'))
  const completedTasks = computed(() => tasks.value.filter(t => t.status === 'completed'))
  
  const tasksByStatus = computed(() => {
    return {
      todo: todoTasks.value,
      in_progress: inProgressTasks.value,
      review: reviewTasks.value,
      completed: completedTasks.value
    }
  })

  const urgentTasks = computed(() => 
    tasks.value.filter(t => t.priority === 'urgent' && t.status !== 'completed')
  )

  const overdueTasks = computed(() => 
    tasks.value.filter(t => t.is_overdue)
  )

  // Actions
  async function fetchTasks(params = {}) {
    loading.value = true
    try {
      const requestParams = Object.keys(params).length > 0 ? params : filters.value
      
      const response = await axios.get('/api/tasks', {
        params: requestParams
      })
      
      // Handle both paginated and non-paginated responses
      if (response.data.data) {
        if (response.data.data.data !== undefined && Array.isArray(response.data.data.data)) {
          tasks.value = response.data.data.data
        } else if (Array.isArray(response.data.data)) {
          tasks.value = response.data.data
        } else {
          tasks.value = []
        }
      } else {
        tasks.value = []
      }
      return response.data
    } catch (error) {
      toast.error('Failed to fetch tasks')
      throw error
    } finally {
      loading.value = false
    }
  }

  async function fetchTask(id) {
    loading.value = true
    try {
      const response = await axios.get(`/api/tasks/${id}`)
      currentTask.value = response.data.data
      return response.data.data
    } catch (error) {
      toast.error('Failed to fetch task')
      throw error
    } finally {
      loading.value = false
    }
  }

  async function createTask(taskData) {
    loading.value = true
    try {
      const response = await axios.post('/api/tasks', taskData)
      const newTask = response.data.data
      tasks.value.unshift(newTask)
      toast.success('Task created successfully')
      return newTask
    } catch (error) {
      toast.error('Failed to create task')
      throw error
    } finally {
      loading.value = false
    }
  }

  async function updateTask(id, taskData) {
    loading.value = true
    try {
      const response = await axios.put(`/api/tasks/${id}`, taskData)
      const updatedTask = response.data.data
      
      // Update task in list
      const index = tasks.value.findIndex(t => t.id === id)
      if (index !== -1) {
        tasks.value[index] = updatedTask
      }
      
      // Update current task if it's the same
      if (currentTask.value?.id === id) {
        currentTask.value = updatedTask
      }
      
      toast.success('Task updated successfully')
      return updatedTask
    } catch (error) {
      toast.error('Failed to update task')
      throw error
    } finally {
      loading.value = false
    }
  }

  async function deleteTask(id) {
    loading.value = true
    try {
      await axios.delete(`/api/tasks/${id}`)
      
      // Remove task from list
      tasks.value = tasks.value.filter(t => t.id !== id)
      
      // Clear current task if it's the deleted one
      if (currentTask.value?.id === id) {
        currentTask.value = null
      }
      
      toast.success('Task deleted successfully')
    } catch (error) {
      toast.error('Failed to delete task')
      throw error
    } finally {
      loading.value = false
    }
  }

  async function updateTaskStatus(id, status) {
    return updateTask(id, { status })
  }

  async function updateTaskPriority(id, priority) {
    return updateTask(id, { priority })
  }

  async function updateTaskPositions(taskPositions) {
    loading.value = true
    try {
      await axios.put('/api/tasks/positions', { tasks: taskPositions })
      toast.success('Task positions updated')
    } catch (error) {
      toast.error('Failed to update task positions')
      throw error
    } finally {
      loading.value = false
    }
  }

  async function fetchStatistics() {
    try {
      const response = await axios.get('/api/tasks/statistics')
      statistics.value = response.data.data
      return response.data.data
    } catch (error) {
      console.error('Failed to fetch statistics:', error)
      throw error
    }
  }

  function setFilter(key, value) {
    filters.value[key] = value
    fetchTasks()
  }

  function clearFilters() {
    filters.value = {
      status: '',
      priority: '',
      assigned_to: '',
      search: '',
      sort_by: 'created_at',
      sort_order: 'desc'
    }
    fetchTasks()
  }

  // Real-time updates
  function handleTaskCreated(task) {
    tasks.value.unshift(task)
  }

  function handleTaskUpdated(task) {
    const index = tasks.value.findIndex(t => t.id === task.id)
    if (index !== -1) {
      tasks.value[index] = task
    }
    if (currentTask.value?.id === task.id) {
      currentTask.value = task
    }
  }

  function handleTaskDeleted(taskId) {
    tasks.value = tasks.value.filter(t => t.id !== taskId)
    if (currentTask.value?.id === taskId) {
      currentTask.value = null
    }
  }

  return {
    // State
    tasks,
    currentTask,
    loading,
    filters,
    statistics,
    
    // Getters
    todoTasks,
    inProgressTasks,
    reviewTasks,
    completedTasks,
    tasksByStatus,
    urgentTasks,
    overdueTasks,
    
    // Actions
    fetchTasks,
    fetchTask,
    createTask,
    updateTask,
    deleteTask,
    updateTaskStatus,
    updateTaskPriority,
    updateTaskPositions,
    fetchStatistics,
    setFilter,
    clearFilters,
    handleTaskCreated,
    handleTaskUpdated,
    handleTaskDeleted
  }
})

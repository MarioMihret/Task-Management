<template>
  <div class="task-detail" v-if="task">
    <!-- Header -->
    <div class="detail-header">
      <div class="header-left">
        <button @click="goBack" class="btn btn-ghost btn-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
        </button>
        <h1>{{ task.title }}</h1>
      </div>
      
      <div class="header-actions">
        <button @click="editTask" class="btn btn-secondary">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
          </svg>
          Edit
        </button>
        <button @click="deleteTask" class="btn btn-outline">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
          </svg>
          Delete
        </button>
      </div>
    </div>
    
    <!-- Main Content -->
    <div class="detail-content">
      <!-- Task Info -->
      <div class="task-info card">
        <div class="info-row">
          <span class="info-label">Status</span>
          <select v-model="task.status" @change="updateStatus" class="form-select compact">
            <option value="todo">To Do</option>
            <option value="in_progress">In Progress</option>
            <option value="review">Review</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        
        <div class="info-row">
          <span class="info-label">Priority</span>
          <select v-model="task.priority" @change="updatePriority" class="form-select compact">
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
            <option value="urgent">Urgent</option>
          </select>
        </div>
        
        <div class="info-row">
          <span class="info-label">Assigned To</span>
          <div class="info-value">
            {{ task.assigned_user?.name || 'Unassigned' }}
          </div>
        </div>
        
        <div class="info-row">
          <span class="info-label">Due Date</span>
          <div class="info-value" :class="{ 'text-red': task.is_overdue }">
            {{ task.due_date ? formatDate(task.due_date) : 'No due date' }}
            <span v-if="task.is_overdue" class="badge badge-priority-urgent">Overdue</span>
          </div>
        </div>
        
        <div class="info-row">
          <span class="info-label">Created By</span>
          <div class="info-value">
            {{ task.user?.name }} on {{ formatDate(task.created_at) }}
          </div>
        </div>
        
        <div class="info-row" v-if="task.tags && task.tags.length > 0">
          <span class="info-label">Tags</span>
          <div class="info-value">
            <span v-for="tag in task.tags" :key="tag" class="task-tag">
              {{ tag }}
            </span>
          </div>
        </div>
      </div>
      
      <!-- Description -->
      <div class="task-description card">
        <h3>Description</h3>
        <p v-if="task.description" class="description-text">{{ task.description }}</p>
        <p v-else class="text-muted">No description provided</p>
      </div>
      
      <!-- Comments Section -->
      <div class="comments-section card">
        <div class="comments-header">
          <h3>Comments ({{ comments.length }})</h3>
        </div>
        
        <!-- Add Comment Form -->
        <div class="add-comment">
          <div class="comment-avatar">
            {{ authStore.userName.charAt(0).toUpperCase() }}
          </div>
          <form @submit.prevent="addComment" class="comment-form">
            <textarea
              v-model="newComment"
              placeholder="Add a comment..."
              class="form-textarea"
              rows="3"
              required
            ></textarea>
            <button type="submit" class="btn btn-primary" :disabled="!newComment.trim() || commentLoading">
              {{ commentLoading ? 'Posting...' : 'Post Comment' }}
            </button>
          </form>
        </div>
        
        <!-- Comments List -->
        <div class="comments-list">
          <div v-if="comments.length === 0" class="empty-comments">
            <p>No comments yet. Be the first to comment!</p>
          </div>
          
          <div v-else v-for="comment in comments" :key="comment.id" class="comment-item">
            <div class="comment-avatar">
              {{ comment.user?.name?.charAt(0).toUpperCase() }}
            </div>
            <div class="comment-content">
              <div class="comment-header">
                <span class="comment-author">{{ comment.user?.name }}</span>
                <span class="comment-time">{{ formatTime(comment.created_at) }}</span>
              </div>
              <div class="comment-text">{{ comment.content }}</div>
              
              <div class="comment-actions" v-if="comment.user_id === authStore.user?.id || authStore.isAdmin">
                <button @click="deleteComment(comment.id)" class="btn btn-ghost btn-sm">
                  Delete
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Activity Log -->
      <div class="activity-section card">
        <h3>Activity Log</h3>
        <div class="activity-list">
          <div v-if="activities.length === 0" class="empty-activity">
            <p>No activity recorded</p>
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
    
    <!-- Edit Task Modal -->
    <TaskFormModal 
      v-if="showEditForm" 
      :task="task"
      @close="showEditForm = false"
      @saved="onTaskUpdated"
    />
  </div>
  
  <div v-else class="loading-state">
    <div class="spinner"></div>
    <p>Loading task details...</p>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useTasksStore } from '@/stores/tasks'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'
import TaskFormModal from '@/components/TaskFormModal.vue'
import axios from '@/services/axios'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'

dayjs.extend(relativeTime)

const route = useRoute()
const router = useRouter()
const tasksStore = useTasksStore()
const authStore = useAuthStore()
const toast = useToast()

const task = ref(null)
const comments = ref([])
const activities = ref([])
const newComment = ref('')
const commentLoading = ref(false)
const showEditForm = ref(false)

onMounted(async () => {
  await fetchTaskDetails()
  await fetchComments()
  await fetchActivities()
})

async function fetchTaskDetails() {
  try {
    const taskId = route.params.id
    task.value = await tasksStore.fetchTask(taskId)
  } catch (error) {
    toast.error('Failed to load task details')
    router.push('/tasks')
  }
}

async function fetchComments() {
  try {
    const response = await axios.get(`/api/tasks/${route.params.id}/comments`)
    comments.value = response.data.data.data || response.data.data
  } catch (error) {
    console.error('Failed to fetch comments:', error)
  }
}

async function fetchActivities() {
  try {
    const response = await axios.get('/api/activity-logs/my', {
      params: { task_id: route.params.id, per_page: 20 }
    })
    activities.value = response.data.data.data || []
  } catch (error) {
    console.error('Failed to fetch activities:', error)
  }
}

async function updateStatus() {
  try {
    await tasksStore.updateTaskStatus(task.value.id, task.value.status)
    toast.success('Status updated')
    fetchActivities()
  } catch (error) {
    toast.error('Failed to update status')
  }
}

async function updatePriority() {
  try {
    await tasksStore.updateTaskPriority(task.value.id, task.value.priority)
    toast.success('Priority updated')
    fetchActivities()
  } catch (error) {
    toast.error('Failed to update priority')
  }
}

async function addComment() {
  if (!newComment.value.trim()) return
  
  commentLoading.value = true
  try {
    const response = await axios.post(`/api/tasks/${task.value.id}/comments`, {
      content: newComment.value
    })
    comments.value.unshift(response.data.data)
    newComment.value = ''
    toast.success('Comment added')
  } catch (error) {
    toast.error('Failed to add comment')
  } finally {
    commentLoading.value = false
  }
}

async function deleteComment(commentId) {
  if (!confirm('Are you sure you want to delete this comment?')) return
  
  try {
    await axios.delete(`/api/tasks/${task.value.id}/comments/${commentId}`)
    comments.value = comments.value.filter(c => c.id !== commentId)
    toast.success('Comment deleted')
  } catch (error) {
    toast.error('Failed to delete comment')
  }
}

function editTask() {
  showEditForm.value = true
}

async function onTaskUpdated(updatedTask) {
  task.value = updatedTask
  showEditForm.value = false
  fetchActivities()
}

async function deleteTask() {
  if (!confirm('Are you sure you want to delete this task?')) return
  
  try {
    await tasksStore.deleteTask(task.value.id)
    toast.success('Task deleted')
    router.push('/tasks')
  } catch (error) {
    toast.error('Failed to delete task')
  }
}

function goBack() {
  router.push('/tasks')
}

function formatDate(date) {
  return dayjs(date).format('MMM DD, YYYY')
}

function formatTime(date) {
  return dayjs(date).fromNow()
}
</script>

<style scoped>
.task-detail {
  max-width: 1200px;
  margin: 0 auto;
}

/* Header */
.detail-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 2rem;
  flex-wrap: wrap;
  gap: 1rem;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.header-left h1 {
  margin: 0;
  font-size: 2rem;
  color: var(--color-gray-900);
}

.header-actions {
  display: flex;
  gap: 0.5rem;
}

/* Content */
.detail-content {
  display: grid;
  gap: 2rem;
}

/* Task Info */
.task-info {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.info-row {
  display: flex;
  align-items: center;
  gap: 2rem;
  padding: 0.75rem 0;
  border-bottom: 1px solid var(--color-gray-100);
}

.info-row:last-child {
  border-bottom: none;
}

.info-label {
  font-weight: 600;
  color: var(--color-gray-700);
  width: 150px;
  flex-shrink: 0;
}

.info-value {
  flex: 1;
  color: var(--color-gray-900);
}

.form-select.compact {
  width: auto;
  min-width: 150px;
}

.task-tag {
  display: inline-block;
  padding: 0.25rem 0.5rem;
  background-color: var(--color-gray-900);
  color: var(--color-white);
  border-radius: var(--radius-sm);
  font-size: 0.75rem;
  margin-right: 0.5rem;
}

/* Description */
.task-description h3 {
  margin-bottom: 1rem;
  color: var(--color-gray-900);
}

.description-text {
  line-height: 1.6;
  color: var(--color-gray-700);
  white-space: pre-wrap;
}

/* Comments */
.comments-section {
  margin-top: 2rem;
}

.comments-header {
  margin-bottom: 1.5rem;
}

.comments-header h3 {
  margin: 0;
  color: var(--color-gray-900);
}

.add-comment {
  display: flex;
  gap: 1rem;
  margin-bottom: 2rem;
  padding-bottom: 2rem;
  border-bottom: 1px solid var(--color-gray-200);
}

.comment-form {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.comment-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background-color: var(--color-black);
  color: var(--color-white);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  flex-shrink: 0;
}

.comments-list {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.comment-item {
  display: flex;
  gap: 1rem;
}

.comment-content {
  flex: 1;
}

.comment-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 0.5rem;
}

.comment-author {
  font-weight: 600;
  color: var(--color-gray-900);
}

.comment-time {
  font-size: 0.75rem;
  color: var(--color-gray-500);
}

.comment-text {
  color: var(--color-gray-700);
  line-height: 1.5;
  white-space: pre-wrap;
}

.comment-actions {
  margin-top: 0.5rem;
}

.empty-comments,
.empty-activity {
  text-align: center;
  padding: 2rem;
  color: var(--color-gray-500);
}

/* Activity */
.activity-section {
  margin-top: 2rem;
}

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-top: 1rem;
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

/* Responsive */
@media (max-width: 768px) {
  .header-left h1 {
    font-size: 1.5rem;
  }
  
  .info-row {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }
  
  .info-label {
    width: auto;
  }
}</style>

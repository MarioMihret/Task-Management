<template>
  <div class="task-card" @click="$emit('click')" :class="{ completed: task.status === 'completed' }">
    <div class="task-header">
      <h3 class="task-title">{{ task.title }}</h3>
      <div class="task-badges">
        <span class="badge" :class="`badge-priority-${task.priority}`">
          {{ task.priority }}
        </span>
        <span class="badge" :class="`badge-status-${task.status}`">
          {{ formatStatus(task.status) }}
        </span>
      </div>
    </div>
    
    <p v-if="task.description" class="task-description">
      {{ truncateText(task.description, 100) }}
    </p>
    
    <div class="task-meta">
      <div class="task-meta-item" v-if="task.assigned_user">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>{{ task.assigned_user.name }}</span>
      </div>
      
      <div class="task-meta-item" v-if="task.due_date">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        <span :class="{ 'text-red': task.is_overdue }">{{ formatDate(task.due_date) }}</span>
      </div>
      
      <div class="task-meta-item" v-if="task.comments_count">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
        </svg>
        <span>{{ task.comments_count }}</span>
      </div>
    </div>
    
    <div v-if="task.tags && task.tags.length > 0" class="task-tags">
      <span v-for="tag in task.tags" :key="tag" class="task-tag">
        {{ tag }}
      </span>
    </div>
  </div>
</template>

<script setup>
import dayjs from 'dayjs'

const props = defineProps({
  task: {
    type: Object,
    required: true
  }
})

defineEmits(['click'])

function formatStatus(status) {
  const statusMap = {
    todo: 'To Do',
    in_progress: 'In Progress',
    review: 'Review',
    completed: 'Completed',
    cancelled: 'Cancelled'
  }
  return statusMap[status] || status
}

function formatDate(date) {
  return dayjs(date).format('MMM DD, YYYY')
}

function truncateText(text, maxLength) {
  if (text.length <= maxLength) return text
  return text.substring(0, maxLength) + '...'
}
</script>

<style scoped>
.task-card {
  background-color: var(--color-white);
  border: 1px solid var(--color-gray-200);
  border-radius: var(--radius-md);
  padding: 1rem;
  cursor: pointer;
  transition: all var(--transition-fast);
}

.task-card:hover {
  border-color: var(--color-gray-400);
  box-shadow: var(--shadow-sm);
  transform: translateX(2px);
}

.task-card.completed {
  opacity: 0.7;
}

.task-card.completed .task-title {
  text-decoration: line-through;
}

.task-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.5rem;
}

.task-title {
  font-size: 1rem;
  font-weight: 600;
  color: var(--color-gray-900);
  margin: 0;
  flex: 1;
}

.task-badges {
  display: flex;
  gap: 0.5rem;
}

.task-description {
  font-size: 0.875rem;
  color: var(--color-gray-600);
  margin-bottom: 0.75rem;
  line-height: 1.5;
}

.task-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
  font-size: 0.75rem;
  color: var(--color-gray-500);
}

.task-meta-item {
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.task-meta-item svg {
  opacity: 0.6;
}

.text-red {
  color: #dc2626;
}

.task-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-top: 0.75rem;
}

.task-tag {
  padding: 0.25rem 0.5rem;
  background-color: var(--color-gray-100);
  color: var(--color-gray-700);
  border-radius: var(--radius-sm);
  font-size: 0.75rem;
}</style>

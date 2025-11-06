import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { useTasksStore } from '@/stores/tasks'
import { useToast } from 'vue-toastification'

window.Pusher = Pusher

let echoInstance = null
const toast = useToast()

export function initializeEcho(token) {
  if (echoInstance) {
    echoInstance.disconnect()
  }

  echoInstance = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY || 'your-pusher-key',
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1',
    encrypted: true,
    auth: {
      headers: {
        Authorization: `Bearer ${token}`
      }
    }
  })

  // Listen for task events
  const tasksStore = useTasksStore()
  
  echoInstance.channel('tasks')
    .listen('.task.created', (e) => {
      console.log('Task created:', e)
      tasksStore.handleTaskCreated(e.task)
      toast.info('New task created')
    })
    .listen('.task.updated', (e) => {
      console.log('Task updated:', e)
      tasksStore.handleTaskUpdated(e.task)
    })
    .listen('.task.deleted', (e) => {
      console.log('Task deleted:', e)
      tasksStore.handleTaskDeleted(e.task.id)
      toast.info('Task deleted')
    })
    .listen('.comment.added', (e) => {
      console.log('Comment added:', e)
      toast.info('New comment added to task')
    })

  return echoInstance
}

export function disconnectEcho() {
  if (echoInstance) {
    echoInstance.disconnect()
    echoInstance = null
  }
}

export function getEchoInstance() {
  return echoInstance
}

export default {
  initializeEcho,
  disconnectEcho,
  getEchoInstance
}

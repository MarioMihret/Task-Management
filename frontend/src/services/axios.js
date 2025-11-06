import axios from 'axios'
import router from '@/router'
import { useToast } from 'vue-toastification'

const toast = useToast()

// Create axios instance
const instance = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000',
  timeout: 10000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
})

// Request interceptor
instance.interceptors.request.use(
  config => {
    // Add auth token to requests
    const token = localStorage.getItem('token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  error => {
    return Promise.reject(error)
  }
)

// Response interceptor
instance.interceptors.response.use(
  response => {
    return response
  },
  error => {
    if (error.response) {
      // Handle 401 Unauthorized
      if (error.response.status === 401) {
        localStorage.removeItem('token')
        router.push('/login')
        toast.error('Session expired. Please login again.')
      }
      
      // Handle 403 Forbidden
      if (error.response.status === 403) {
        toast.error('You do not have permission to perform this action.')
      }
      
      // Handle 404 Not Found
      if (error.response.status === 404) {
        toast.error('Resource not found.')
      }
      
      // Handle 422 Validation Error
      if (error.response.status === 422) {
        const errors = error.response.data.errors
        if (errors) {
          const firstError = Object.values(errors)[0]
          if (Array.isArray(firstError)) {
            toast.error(firstError[0])
          }
        }
      }
      
      // Handle 500 Server Error
      if (error.response.status >= 500) {
        toast.error('Server error. Please try again later.')
      }
    } else if (error.request) {
      // Request was made but no response received
      toast.error('Network error. Please check your connection.')
    } else {
      // Something else happened
      toast.error('An unexpected error occurred.')
    }
    
    return Promise.reject(error)
  }
)

export default instance

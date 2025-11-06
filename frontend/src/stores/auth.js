import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import axios from '@/services/axios'
import router from '@/router'
import { useToast } from 'vue-toastification'

const toast = useToast()

export const useAuthStore = defineStore('auth', () => {
  // State
  const user = ref(null)
  const token = ref(null)
  const loading = ref(false)

  // Getters
  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => user.value?.role === 'admin')
  const userName = computed(() => user.value?.name || '')
  const userEmail = computed(() => user.value?.email || '')
  const userAvatar = computed(() => user.value?.avatar || '')

  // Actions
  async function login(credentials) {
    loading.value = true
    try {
      const response = await axios.post('/api/auth/login', credentials)
      const { access_token, user: userData } = response.data

      // Store token and user data
      token.value = access_token
      user.value = userData
      
      // Save token to localStorage
      localStorage.setItem('token', access_token)
      
      // Set axios default header
      axios.defaults.headers.common['Authorization'] = `Bearer ${access_token}`

      toast.success('Login successful!')
      
      // Redirect to dashboard or intended page
      const redirect = router.currentRoute.value.query.redirect || '/dashboard'
      router.push(redirect)
      
      return response.data
    } catch (error) {
      const message = error.response?.data?.message || 'Login failed'
      toast.error(message)
      throw error
    } finally {
      loading.value = false
    }
  }

  async function register(userData) {
    loading.value = true
    try {
      const response = await axios.post('/api/auth/register', userData)
      const { access_token, user: newUser } = response.data

      // Store token and user data
      token.value = access_token
      user.value = newUser
      
      // Save token to localStorage
      localStorage.setItem('token', access_token)
      
      // Set axios default header
      axios.defaults.headers.common['Authorization'] = `Bearer ${access_token}`

      toast.success('Registration successful!')
      router.push('/dashboard')
      
      return response.data
    } catch (error) {
      const message = error.response?.data?.message || 'Registration failed'
      toast.error(message)
      throw error
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    loading.value = true
    try {
      await axios.post('/api/auth/logout')
      toast.success('Logged out successfully')
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      // Clear auth data
      token.value = null
      user.value = null
      
      // Remove token from localStorage
      localStorage.removeItem('token')
      
      // Remove axios default header
      delete axios.defaults.headers.common['Authorization']
      
      // Redirect to login
      router.push('/login')
      loading.value = false
    }
  }

  async function fetchUser() {
    loading.value = true
    try {
      const response = await axios.get('/api/auth/me')
      user.value = response.data.data
      return response.data.data
    } catch (error) {
      console.error('Failed to fetch user:', error)
      throw error
    } finally {
      loading.value = false
    }
  }

  async function updateProfile(profileData) {
    loading.value = true
    try {
      const response = await axios.put('/api/auth/profile', profileData)
      user.value = response.data.data
      toast.success('Profile updated successfully')
      return response.data.data
    } catch (error) {
      const message = error.response?.data?.message || 'Failed to update profile'
      toast.error(message)
      throw error
    } finally {
      loading.value = false
    }
  }

  async function refreshToken() {
    try {
      const response = await axios.post('/api/auth/refresh')
      const { access_token } = response.data
      
      token.value = access_token
      localStorage.setItem('token', access_token)
      axios.defaults.headers.common['Authorization'] = `Bearer ${access_token}`
      
      return response.data
    } catch (error) {
      console.error('Failed to refresh token:', error)
      logout()
      throw error
    }
  }

  return {
    // State
    user,
    token,
    loading,
    
    // Getters
    isAuthenticated,
    isAdmin,
    userName,
    userEmail,
    userAvatar,
    
    // Actions
    login,
    register,
    logout,
    fetchUser,
    updateProfile,
    refreshToken
  }
})

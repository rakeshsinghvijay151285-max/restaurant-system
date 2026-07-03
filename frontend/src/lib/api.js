/**
 * Axios instance for Laravel API.
 * Base URL uses proxy in dev (Vite) so /api points to Laravel; withCredentials for Sanctum cookie if needed.
 */
import axios from 'axios'

const baseURL = import.meta.env.VITE_API_URL || '/api'

const api = axios.create({
  baseURL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
  withCredentials: true,
})

api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401) {
      const token = localStorage.getItem('restaurant_auth_token')
      if (token) {
        localStorage.removeItem('restaurant_auth_token')
        delete api.defaults.headers.common['Authorization']
        window.dispatchEvent(new Event('auth:logout'))
      }
    }
    return Promise.reject(err)
  }
)

export default api

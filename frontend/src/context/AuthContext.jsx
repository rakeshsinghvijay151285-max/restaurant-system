/**
 * Auth context: provides user state and login/logout/register functions.
 * Persists token in localStorage and sends it on API requests via axios.
 */
import { createContext, useContext, useState, useEffect, useCallback } from 'react'
import api from '../lib/api'

const AuthContext = createContext(null)

const TOKEN_KEY = 'restaurant_auth_token'

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)

  const setToken = useCallback((token) => {
    if (token) {
      localStorage.setItem(TOKEN_KEY, token)
      api.defaults.headers.common['Authorization'] = `Bearer ${token}`
    } else {
      localStorage.removeItem(TOKEN_KEY)
      delete api.defaults.headers.common['Authorization']
    }
  }, [])

  const fetchUser = useCallback(async () => {
    const token = localStorage.getItem(TOKEN_KEY)
    if (!token) {
      setUser(null)
      setLoading(false)
      return
    }
    setToken(token)
    try {
      const { data } = await api.get('/user')
      setUser(data.user)
    } catch {
      setToken(null)
      setUser(null)
    } finally {
      setLoading(false)
    }
  }, [setToken])

  useEffect(() => {
    fetchUser()
  }, [fetchUser])

  useEffect(() => {
    const onLogout = () => {
      setToken(null)
      setUser(null)
    }
    window.addEventListener('auth:logout', onLogout)
    return () => window.removeEventListener('auth:logout', onLogout)
  }, [setToken])

  const login = useCallback(async (email, password) => {
    const { data } = await api.post('/login', { email, password })
    setToken(data.token)
    setUser(data.user)
    return data
  }, [setToken])

  const register = useCallback(async (payload) => {
    const { data } = await api.post('/register', payload)
    setToken(data.token)
    setUser(data.user)
    return data
  }, [setToken])

  const logout = useCallback(async () => {
    try {
      await api.post('/logout')
    } catch (_) {}
    setToken(null)
    setUser(null)
  }, [setToken])

  const value = { user, loading, login, register, logout, refreshUser: fetchUser }
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used within AuthProvider')
  return ctx
}

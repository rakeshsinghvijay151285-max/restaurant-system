/**
 * Login page: email/password form; redirects to home or previous location on success.
 */
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import toast from 'react-hot-toast'
import styles from './Auth.module.css'

export default function Login() {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [loading, setLoading] = useState(false)
  const { login } = useAuth()
  const navigate = useNavigate()

  const handleSubmit = async (e) => {
    e.preventDefault()
    setLoading(true)
    try {
      await login(email, password)
      toast.success('Logged in')
      navigate('/')
    } catch (err) {
      const msg = err.response?.data?.message ?? err.response?.data?.errors?.email?.[0] ?? 'Login failed'
      toast.error(msg)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className={styles.wrap}>
      <form onSubmit={handleSubmit} className={styles.form}>
        <h1>Log in</h1>
        <label>
          <span className="sr-only">Email</span>
          <input
            type="email"
            placeholder="Email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
            autoComplete="email"
            className={styles.input}
          />
        </label>
        <label>
          <span className="sr-only">Password</span>
          <input
            type="password"
            placeholder="Password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            required
            autoComplete="current-password"
            className={styles.input}
          />
        </label>
        <button type="submit" disabled={loading} className={styles.submit}>
          {loading ? 'Signing in…' : 'Sign in'}
        </button>
        <p className={styles.footer}>
          Don’t have an account? <Link to="/register">Sign up</Link>
        </p>
      </form>
    </div>
  )
}

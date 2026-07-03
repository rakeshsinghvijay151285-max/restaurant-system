/**
 * Register page: name, email, password, optional phone and role.
 */
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import toast from 'react-hot-toast'
import styles from './Auth.module.css'

export default function Register() {
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [phone, setPhone] = useState('')
  const [role, setRole] = useState('customer')
  const [loading, setLoading] = useState(false)
  const { register } = useAuth()
  const navigate = useNavigate()

  const handleSubmit = async (e) => {
    e.preventDefault()
    if (password !== passwordConfirmation) {
      toast.error('Passwords do not match')
      return
    }
    setLoading(true)
    try {
      await register({ name, email, password, password_confirmation: passwordConfirmation, phone, role })
      toast.success('Account created')
      navigate('/')
    } catch (err) {
      const msg = err.response?.data?.message ?? Object.values(err.response?.data?.errors ?? {}).flat()[0] ?? 'Registration failed'
      toast.error(msg)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className={styles.wrap}>
      <form onSubmit={handleSubmit} className={styles.form}>
        <h1>Sign up</h1>
        <label>
          <span className="sr-only">Name</span>
          <input
            type="text"
            placeholder="Name"
            value={name}
            onChange={(e) => setName(e.target.value)}
            required
            className={styles.input}
          />
        </label>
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
            autoComplete="new-password"
            className={styles.input}
          />
        </label>
        <label>
          <span className="sr-only">Confirm password</span>
          <input
            type="password"
            placeholder="Confirm password"
            value={passwordConfirmation}
            onChange={(e) => setPasswordConfirmation(e.target.value)}
            required
            className={styles.input}
          />
        </label>
        <label>
          <span className="sr-only">Phone</span>
          <input
            type="tel"
            placeholder="Phone (optional)"
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
            className={styles.input}
          />
        </label>
        <label>
          <span className="sr-only">Role</span>
          <select value={role} onChange={(e) => setRole(e.target.value)} className={styles.input}>
            <option value="customer">Customer</option>
            <option value="restaurant_admin">Restaurant Admin</option>
            <option value="delivery_partner">Delivery Partner</option>
          </select>
        </label>
        <button type="submit" disabled={loading} className={styles.submit}>
          {loading ? 'Creating…' : 'Create account'}
        </button>
        <p className={styles.footer}>
          Already have an account? <Link to="/login">Log in</Link>
        </p>
      </form>
    </div>
  )
}

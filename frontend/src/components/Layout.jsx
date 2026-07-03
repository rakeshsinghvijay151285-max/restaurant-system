/**
 * Main layout: header with nav and outlet for child routes.
 */
import { Outlet } from 'react-router-dom'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import styles from './Layout.module.css'

export default function Layout() {
  const { user, logout } = useAuth()

  return (
    <div className={styles.layout}>
      <header className={styles.header}>
        <Link to="/" className={styles.logo}>
          <span className={styles.logoText}>Restaurant</span>
          <span className={styles.logoAccent}>Booking</span>
        </Link>
        <nav className={styles.nav}>
          <Link to="/restaurants">Restaurants</Link>
          {user ? (
            <>
              <Link to="/bookings">My Bookings</Link>
              <Link to="/orders">My Orders</Link>
              <button type="button" onClick={logout} className={styles.btnLogout}>
                Logout
              </button>
            </>
          ) : (
            <>
              <Link to="/login">Login</Link>
              <Link to="/register" className={styles.btnRegister}>Sign up</Link>
            </>
          )}
        </nav>
      </header>
      <main className={styles.main}>
        <Outlet />
      </main>
      <footer className={styles.footer}>
        <p>Restaurant Booking & Delivery — Secure payments: Stripe, Paytm, Google Pay</p>
      </footer>
    </div>
  )
}

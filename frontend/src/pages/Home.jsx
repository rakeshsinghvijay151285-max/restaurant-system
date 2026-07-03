/**
 * Home page: hero and CTA to browse restaurants or login.
 */
import { Link } from 'react-router-dom'
import styles from './Home.module.css'

export default function Home() {
  return (
    <div className={styles.home}>
      <section className={styles.hero}>
        <h1 className={styles.heroTitle}>
          Book tables & order food
          <span className={styles.heroAccent}> with one tap</span>
        </h1>
        <p className={styles.heroSub}>
          Online and offline reservations. Multiple payment options: Stripe, Paytm, Google Pay.
        </p>
        <div className={styles.heroCta}>
          <Link to="/restaurants" className={styles.ctaPrimary}>
            Browse restaurants
          </Link>
          <Link to="/register" className={styles.ctaSecondary}>
            Create account
          </Link>
        </div>
      </section>
    </div>
  )
}

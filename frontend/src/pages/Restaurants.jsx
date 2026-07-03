/**
 * Restaurants list: fetches from API, supports search and city filter.
 */
import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import api from '../lib/api'
import styles from './Restaurants.module.css'

export default function Restaurants() {
  const [list, setList] = useState([])
  const [loading, setLoading] = useState(true)
  const [search, setSearch] = useState('')
  const [city, setCity] = useState('')

  useEffect(() => {
    let cancelled = false
    const params = new URLSearchParams()
    if (search) params.set('search', search)
    if (city) params.set('city', city)
    api.get(`/restaurants?${params}`)
      .then(({ data }) => {
        if (!cancelled) setList(data.data ?? data)
      })
      .catch(() => { if (!cancelled) setList([]) })
      .finally(() => { if (!cancelled) setLoading(false) })
    return () => { cancelled = true }
  }, [search, city])

  return (
    <div className={styles.page}>
      <h1>Restaurants</h1>
      <div className={styles.filters}>
        <input
          type="text"
          placeholder="Search name or description"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className={styles.input}
        />
        <input
          type="text"
          placeholder="City"
          value={city}
          onChange={(e) => setCity(e.target.value)}
          className={styles.input}
        />
      </div>
      {loading ? (
        <p className={styles.muted}>Loading…</p>
      ) : list.length === 0 ? (
        <p className={styles.muted}>No restaurants found.</p>
      ) : (
        <ul className={styles.grid}>
          {list.map((r) => (
            <li key={r.id}>
              <Link to={`/restaurants/${r.id}`} className={styles.card}>
                {r.cover_image_url && (
                  <img src={r.cover_image_url} alt="" className={styles.cardImg} />
                )}
                <div className={styles.cardBody}>
                  <h2>{r.name}</h2>
                  <p className={styles.cardMeta}>{r.city} · {r.restaurant_tables_count ?? 0} tables</p>
                </div>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

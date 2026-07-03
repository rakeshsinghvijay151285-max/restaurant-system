/**
 * My Bookings: list and create table bookings (online/offline).
 * Create form: restaurant, date, time, guest count, table selection.
 */
import { useState, useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import api from '../lib/api'
import toast from 'react-hot-toast'
import styles from './Bookings.module.css'

export default function Bookings() {
  const location = useLocation()
  const prefilledRestaurantId = location.state?.restaurantId
  const [bookings, setBookings] = useState([])
  const [restaurants, setRestaurants] = useState([])
  const [tables, setTables] = useState([])
  const [loading, setLoading] = useState(true)
  const [formOpen, setFormOpen] = useState(!!prefilledRestaurantId)
  const [form, setForm] = useState({
    restaurant_id: prefilledRestaurantId || '',
    booking_type: 'online',
    booking_date: '',
    start_time: '',
    end_time: '',
    guest_count: 2,
    restaurant_table_ids: [],
    special_requests: '',
  })

  useEffect(() => {
    api.get('/bookings').then(({ data }) => {
      setBookings(data.data ?? data)
    }).catch(() => setBookings([])).finally(() => setLoading(false))
  }, [])

  useEffect(() => {
    if (!formOpen) return
    api.get('/restaurants').then(({ data }) => {
      setRestaurants(data.data ?? data)
    }).catch(() => setRestaurants([]))
  }, [formOpen])

  useEffect(() => {
    if (!form.restaurant_id) {
      setTables([])
      return
    }
    api.get(`/restaurants/${form.restaurant_id}`).then(({ data }) => {
      setTables(data.restaurant_tables ?? [])
    }).catch(() => setTables([]))
  }, [form.restaurant_id])

  const handleSubmit = async (e) => {
    e.preventDefault()
    if (!form.restaurant_id || !form.booking_date || !form.start_time || !form.end_time || form.restaurant_table_ids.length === 0) {
      toast.error('Please fill required fields and select at least one table')
      return
    }
    try {
      await api.post('/bookings', {
        ...form,
        restaurant_id: Number(form.restaurant_id),
      })
      toast.success('Booking created')
      setFormOpen(false)
      setForm({ ...form, restaurant_id: '', booking_date: '', start_time: '', end_time: '', restaurant_table_ids: [] })
      api.get('/bookings').then(({ data }) => setBookings(data.data ?? data))
    } catch (err) {
      const msg = err.response?.data?.message ?? Object.values(err.response?.data?.errors ?? {}).flat()[0] ?? 'Failed to create booking'
      toast.error(msg)
    }
  }

  const toggleTable = (id) => {
    setForm((prev) => ({
      ...prev,
      restaurant_table_ids: prev.restaurant_table_ids.includes(id)
        ? prev.restaurant_table_ids.filter((x) => x !== id)
        : [...prev.restaurant_table_ids, id],
    }))
  }

  return (
    <div className={styles.page}>
      <h1>My Bookings</h1>
      <button type="button" onClick={() => setFormOpen((o) => !o)} className={styles.toggleBtn}>
        {formOpen ? 'Cancel' : 'New booking'}
      </button>

      {formOpen && (
        <form onSubmit={handleSubmit} className={styles.form}>
          <label>
            Restaurant
            <select
              value={form.restaurant_id}
              onChange={(e) => setForm({ ...form, restaurant_id: e.target.value })}
              required
              className={styles.input}
            >
              <option value="">Select</option>
              {restaurants.map((r) => (
                <option key={r.id} value={r.id}>{r.name}</option>
              ))}
            </select>
          </label>
          <label>
            Type
            <select
              value={form.booking_type}
              onChange={(e) => setForm({ ...form, booking_type: e.target.value })}
              className={styles.input}
            >
              <option value="online">Online</option>
              <option value="offline">Offline</option>
            </select>
          </label>
          <label>
            Date
            <input
              type="date"
              value={form.booking_date}
              onChange={(e) => setForm({ ...form, booking_date: e.target.value })}
              min={new Date().toISOString().slice(0, 10)}
              required
              className={styles.input}
            />
          </label>
          <label>
            Start time
            <input
              type="time"
              value={form.start_time}
              onChange={(e) => setForm({ ...form, start_time: e.target.value })}
              required
              className={styles.input}
            />
          </label>
          <label>
            End time
            <input
              type="time"
              value={form.end_time}
              onChange={(e) => setForm({ ...form, end_time: e.target.value })}
              required
              className={styles.input}
            />
          </label>
          <label>
            Guests
            <input
              type="number"
              min={1}
              max={50}
              value={form.guest_count}
              onChange={(e) => setForm({ ...form, guest_count: Number(e.target.value) })}
              className={styles.input}
            />
          </label>
          <div>
            <span>Tables</span>
            <div className={styles.tableChips}>
              {tables.map((t) => (
                <label key={t.id} className={styles.chip}>
                  <input
                    type="checkbox"
                    checked={form.restaurant_table_ids.includes(t.id)}
                    onChange={() => toggleTable(t.id)}
                  />
                  {t.name} (capacity {t.capacity})
                </label>
              ))}
            </div>
          </div>
          <label>
            Special requests
            <textarea
              value={form.special_requests}
              onChange={(e) => setForm({ ...form, special_requests: e.target.value })}
              className={styles.input}
              rows={2}
            />
          </label>
          <button type="submit" className={styles.submit}>Create booking</button>
        </form>
      )}

      {loading ? (
        <p className={styles.muted}>Loading…</p>
      ) : bookings.length === 0 ? (
        <p className={styles.muted}>No bookings yet.</p>
      ) : (
        <ul className={styles.list}>
          {bookings.map((b) => (
            <li key={b.id} className={styles.card}>
              <strong>{b.restaurant?.name ?? 'Restaurant'}</strong>
              <p>{b.booking_date} {b.start_time}–{b.end_time} · {b.guest_count} guests · {b.status}</p>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

/**
 * My Orders: list orders for the current user with status.
 */
import { useState, useEffect } from 'react'
import api from '../lib/api'
import styles from './Orders.module.css'

export default function Orders() {
  const [orders, setOrders] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    api.get('/orders')
      .then(({ data }) => setOrders(data.data ?? data))
      .catch(() => setOrders([]))
      .finally(() => setLoading(false))
  }, [])

  if (loading) return <p className={styles.muted}>Loading…</p>

  if (orders.length === 0) {
    return (
      <div className={styles.page}>
        <h1>My Orders</h1>
        <p className={styles.muted}>No orders yet. Order from a restaurant to see them here.</p>
      </div>
    )
  }

  return (
    <div className={styles.page}>
      <h1>My Orders</h1>
      <ul className={styles.list}>
        {orders.map((o) => (
          <li key={o.id} className={styles.card}>
            <div className={styles.cardHead}>
              <strong>#{o.id} — {o.restaurant?.name ?? 'Restaurant'}</strong>
              <span className={styles.status}>{o.status}</span>
            </div>
            <p className={styles.meta}>{o.order_type} · ₹{Number(o.total_amount).toFixed(2)}</p>
            {o.items?.length > 0 && (
              <ul className={styles.items}>
                {o.items.map((i) => (
                  <li key={i.id}>{i.menu_item?.name ?? 'Item'} × {i.quantity}</li>
                ))}
              </ul>
            )}
          </li>
        ))}
      </ul>
    </div>
  )
}

/**
 * Restaurant detail: menu, tables, and actions to book or order.
 * Fetches single restaurant with tables and menu; supports add-to-cart for ordering.
 */
import { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import api from '../lib/api'
import { useAuth } from '../context/AuthContext'
import toast from 'react-hot-toast'
import styles from './RestaurantDetail.module.css'

export default function RestaurantDetail() {
  const { id } = useParams()
  const navigate = useNavigate()
  const { user } = useAuth()
  const [restaurant, setRestaurant] = useState(null)
  const [loading, setLoading] = useState(true)
  const [cart, setCart] = useState([])

  useEffect(() => {
    api.get(`/restaurants/${id}`)
      .then(({ data }) => setRestaurant(data))
      .catch(() => toast.error('Failed to load restaurant'))
      .finally(() => setLoading(false))
  }, [id])

  const addToCart = (item, qty = 1) => {
    setCart((prev) => {
      const existing = prev.find((x) => x.menu_item_id === item.id)
      if (existing) {
        return prev.map((x) =>
          x.menu_item_id === item.id ? { ...x, quantity: x.quantity + qty } : x
        )
      }
      return [...prev, { menu_item_id: item.id, name: item.name, price: item.price, quantity: qty }]
    })
    toast.success('Added to cart')
  }

  const removeFromCart = (menuItemId) => {
    setCart((prev) => prev.filter((x) => x.menu_item_id !== menuItemId))
  }

  const goToCheckout = () => {
    if (!user) {
      toast.error('Please log in to order')
      navigate('/login')
      return
    }
    if (cart.length === 0) {
      toast.error('Cart is empty')
      return
    }
    navigate('/checkout', { state: { restaurantId: restaurant.id, restaurantName: restaurant.name, items: cart } })
  }

  const goToBooking = () => {
    if (!user) {
      toast.error('Please log in to book a table')
      navigate('/login')
      return
    }
    navigate('/bookings', { state: { restaurantId: restaurant.id } })
  }

  if (loading || !restaurant) return <div className={styles.loading}>Loading…</div>

  const cartTotal = cart.reduce((sum, i) => sum + Number(i.price) * i.quantity, 0)

  return (
    <div className={styles.page}>
      <div className={styles.header}>
        {restaurant.cover_image_url && (
          <img src={restaurant.cover_image_url} alt="" className={styles.cover} />
        )}
        <h1>{restaurant.name}</h1>
        <p className={styles.meta}>{restaurant.address}, {restaurant.city}</p>
        <p className={styles.desc}>{restaurant.description}</p>
      </div>

      <div className={styles.actions}>
        <button type="button" onClick={goToBooking} className={styles.btn}>
          Book a table
        </button>
      </div>

      <section className={styles.section}>
        <h2>Menu</h2>
        {restaurant.menu_categories?.map((cat) => (
          <div key={cat.id} className={styles.category}>
            <h3>{cat.name}</h3>
            <ul className={styles.menuList}>
              {cat.menu_items?.map((item) => (
                <li key={item.id} className={styles.menuItem}>
                  <div>
                    <strong>{item.name}</strong>
                    {item.description && <p className={styles.itemDesc}>{item.description}</p>}
                    <span className={styles.price}>₹{item.price}</span>
                  </div>
                  <button
                    type="button"
                    onClick={() => addToCart(item)}
                    className={styles.addBtn}
                    disabled={!item.is_available}
                  >
                    Add
                  </button>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </section>

      {cart.length > 0 && (
        <aside className={styles.cart}>
          <h3>Your order</h3>
          <ul>
            {cart.map((i) => (
              <li key={i.menu_item_id}>
                {i.name} × {i.quantity} — ₹{(Number(i.price) * i.quantity).toFixed(2)}
                <button type="button" onClick={() => removeFromCart(i.menu_item_id)} className={styles.removeBtn}>×</button>
              </li>
            ))}
          </ul>
          <p className={styles.cartTotal}>Total: ₹{cartTotal.toFixed(2)}</p>
          <button type="button" onClick={goToCheckout} className={styles.checkoutBtn}>
            Proceed to checkout
          </button>
        </aside>
      )}
    </div>
  )
}

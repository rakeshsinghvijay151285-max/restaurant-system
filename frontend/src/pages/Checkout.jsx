/**
 * Checkout: place order and choose payment gateway (Stripe, Paytm, Google Pay).
 * Reads cart from location state; creates order via API then initiates payment.
 */
import { useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import api from '../lib/api'
import toast from 'react-hot-toast'
import styles from './Checkout.module.css'

export default function Checkout() {
  const { state } = useLocation()
  const navigate = useNavigate()
  const [step, setStep] = useState('order') // order | payment
  const [order, setOrder] = useState(null)
  const [loading, setLoading] = useState(false)
  const [gateway, setGateway] = useState('stripe')
  const [orderType, setOrderType] = useState('delivery')
  const [deliveryAddress, setDeliveryAddress] = useState('')

  const restaurantId = state?.restaurantId
  const items = state?.items ?? []

  if (!restaurantId || !items.length) {
    return (
      <div className={styles.page}>
        <p>No items to checkout. <button type="button" onClick={() => navigate('/restaurants')} className={styles.link}>Browse restaurants</button></p>
      </div>
    )
  }

  const subtotal = items.reduce((sum, i) => sum + Number(i.price) * i.quantity, 0)
  const deliveryFee = orderType === 'delivery' ? 40 : 0
  const total = subtotal + deliveryFee

  const placeOrder = async () => {
    if (orderType === 'delivery' && !deliveryAddress.trim()) {
      toast.error('Please enter delivery address')
      return
    }
    setLoading(true)
    try {
      const payload = {
        restaurant_id: restaurantId,
        order_type: orderType,
        delivery_address: orderType === 'delivery' ? deliveryAddress : null,
        items: items.map((i) => ({
          menu_item_id: i.menu_item_id,
          quantity: i.quantity,
          notes: null,
        })),
      }
      const { data } = await api.post('/orders', payload)
      setOrder(data.order)
      setStep('payment')
    } catch (err) {
      const msg = err.response?.data?.message ?? Object.values(err.response?.data?.errors ?? {}).flat()[0] ?? 'Failed to place order'
      toast.error(msg)
    } finally {
      setLoading(false)
    }
  }

  const initiatePayment = async () => {
    setLoading(true)
    try {
      const { data } = await api.post('/payments/initiate', {
        amount: total,
        currency: 'INR',
        gateway,
        order_id: order?.id,
        return_url: window.location.origin + '/orders',
        cancel_url: window.location.origin + '/checkout',
      })
      if (data.redirect_url) {
        window.location.href = data.redirect_url
        return
      }
      toast.success('Payment initiated. ' + (data.message ?? ''))
      navigate('/orders')
    } catch (err) {
      const msg = err.response?.data?.message ?? 'Payment failed'
      toast.error(msg)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className={styles.page}>
      <h1>Checkout</h1>

      {step === 'order' && (
        <>
          <div className={styles.section}>
            <h2>Order type</h2>
            <div className={styles.radioGroup}>
              {['dine_in', 'takeaway', 'delivery'].map((t) => (
                <label key={t} className={styles.radio}>
                  <input
                    type="radio"
                    name="orderType"
                    value={t}
                    checked={orderType === t}
                    onChange={() => setOrderType(t)}
                  />
                  {t.replace('_', ' ')}
                </label>
              ))}
            </div>
            {orderType === 'delivery' && (
              <label className={styles.label}>
                Delivery address
                <textarea
                  value={deliveryAddress}
                  onChange={(e) => setDeliveryAddress(e.target.value)}
                  placeholder="Full address"
                  className={styles.input}
                  rows={2}
                  required={orderType === 'delivery'}
                />
              </label>
            )}
          </div>
          <div className={styles.section}>
            <h2>Summary</h2>
            <ul className={styles.summary}>
              {items.map((i) => (
                <li key={i.menu_item_id}>{i.name} × {i.quantity} — ₹{(Number(i.price) * i.quantity).toFixed(2)}</li>
              ))}
            </ul>
            <p>Subtotal: ₹{subtotal.toFixed(2)}</p>
            {deliveryFee > 0 && <p>Delivery: ₹{deliveryFee.toFixed(2)}</p>}
            <p className={styles.total}>Total: ₹{total.toFixed(2)}</p>
          </div>
          <button type="button" onClick={placeOrder} disabled={loading} className={styles.btn}>
            {loading ? 'Placing order…' : 'Place order'}
          </button>
        </>
      )}

      {step === 'payment' && order && (
        <>
          <p className={styles.muted}>Order #{order.id} placed. Choose payment method.</p>
          <div className={styles.section}>
            <h2>Payment</h2>
            <div className={styles.radioGroup}>
              {['stripe', 'paytm', 'google_pay'].map((g) => (
                <label key={g} className={styles.radio}>
                  <input
                    type="radio"
                    name="gateway"
                    value={g}
                    checked={gateway === g}
                    onChange={() => setGateway(g)}
                  />
                  {g.replace('_', ' ')}
                </label>
              ))}
            </div>
          </div>
          <button type="button" onClick={initiatePayment} disabled={loading} className={styles.btn}>
            {loading ? 'Redirecting…' : 'Pay ₹' + total.toFixed(2)}
          </button>
        </>
      )}
    </div>
  )
}

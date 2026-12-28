# Ecommerce API (`/api/v1`)

Token-based JSON API for the Laravel ecommerce app.

## Setup

```bash
php artisan migrate
```

Base URL: `http://your-domain/api/v1`

Auth header for protected routes:

```http
Authorization: Bearer {access_token}
Accept: application/json
```

---

## Auth

| Method | Endpoint | Auth | Body |
|--------|----------|------|------|
| POST | `/register` | No | `name`, `email`, `password`, `password_confirmation`, `mobile?` |
| POST | `/login` | No | `email`, `password` |
| GET | `/me` | Yes | - |
| POST | `/logout` | Yes | - |
| POST | `/logout-all` | Yes | - |

Login/register response includes `access_token` (valid 30 days).

---

## Catalog (public)

| Method | Endpoint | Notes |
|--------|----------|-------|
| GET | `/home` | Slides, categories, featured & sale products |
| GET | `/products` | Filters: `q`, `size`, `order`, `brands`, `categories`, `min`, `max` |
| GET | `/products/{slugOrId}` | Product details + related |
| GET | `/categories` | All categories |
| GET | `/brands` | All brands |
| GET | `/search?q=` | Live product search |

---

## Cart (auth)

| Method | Endpoint | Body |
|--------|----------|------|
| GET | `/cart` | - |
| POST | `/cart` | `product_id`, `quantity?` |
| PUT | `/cart/{id}` | `quantity` |
| DELETE | `/cart/{id}` | - |
| DELETE | `/cart` | Clear cart |
| POST | `/cart/coupon` | `coupon_code` |
| DELETE | `/cart/coupon` | - |

---

## Wishlist (auth)

| Method | Endpoint | Body |
|--------|----------|------|
| GET | `/wishlist` | - |
| POST | `/wishlist` | `product_id` |
| DELETE | `/wishlist/{id}` | - |
| DELETE | `/wishlist` | Clear |
| POST | `/wishlist/{id}/move-to-cart` | - |

---

## Orders (auth)

| Method | Endpoint | Body |
|--------|----------|------|
| GET | `/orders` | - |
| GET | `/orders/{id}` | - |
| POST | `/orders` | `mode` (`cod`/`card`/`paypal`) + address fields if no default address |
| POST | `/orders/{id}/cancel` | - |

Checkout address fields (when user has no default address):  
`name`, `phone`, `zip`, `state`, `city`, `address`, `locality`, `landmark`, `mode`

---

## Admin (auth + admin user)

Admin = user with email `admin@example.com` and `utype = ADM`.

| Method | Endpoint |
|--------|----------|
| GET | `/admin/dashboard` |
| GET | `/admin/search?q=` |
| GET | `/admin/products` |
| POST | `/admin/products` |
| PUT | `/admin/products/{id}` |
| DELETE | `/admin/products/{id}` |
| GET | `/admin/orders` |
| GET | `/admin/orders/{id}` |
| PUT | `/admin/orders/{id}/status` | body: `status` = `ordered`/`delivered`/`canceled` |
| GET | `/admin/brands` |
| GET | `/admin/categories` |
| GET | `/admin/coupons` |
| GET | `/admin/slides` |
| GET | `/admin/contacts` |

---

## Example (Postman / curl)

```bash
# Login
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"user@example.com\",\"password\":\"password\"}"

# Products
curl http://127.0.0.1:8000/api/v1/products \
  -H "Accept: application/json"

# Add to cart
curl -X POST http://127.0.0.1:8000/api/v1/cart \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d "{\"product_id\":1,\"quantity\":2}"
```

## Response format

```json
{
  "success": true,
  "message": "Success",
  "data": {}
}
```

## Notes

- API cart/wishlist are **database-backed** (separate from web session cart).
- Tokens are stored hashed in `api_tokens`.
- Always send `Accept: application/json` so validation errors return JSON.

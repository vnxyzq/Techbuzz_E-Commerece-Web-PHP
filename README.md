# TechBuzz

## Overview

TechBuzz is a demo electronics storefront with customer accounts, a shopping cart,
checkout, and an admin area for managing the catalog, customers, and orders. The
front end is served as static HTML pages; PHP endpoints provide the JSON API.

## Technologies

- PHP 8.0+ with PDO
- MySQL or MariaDB (the included SQL dump was generated from MariaDB 10.4)
- HTML, CSS, and vanilla JavaScript
- Bootstrap and other UI libraries loaded from CDNs
- Apache and MySQL/MariaDB through XAMPP for local development

No Composer or npm install/build step is required.

## Storage approach and limitations

- MySQL/MariaDB is the persistent store for products, categories, customers,
  addresses, and orders. The PDO connection uses prepared statements.
- PHP sessions hold login state and the server-side cart.
- `localStorage` is used for browser preferences and UI caches/selections; it is
  not the authoritative store for customer or order data.
- Uploaded product images are stored under `assets/uploads/products/`.
- The project is intended as a local/demo application. Checkout currently offers
  Cash on Delivery; GCash, Maya, and bank transfer are disabled demo options and
  no payment gateway is integrated.
- Some front-end libraries load from third-party CDNs, so those features need
  internet access. Account map/autocomplete features are optional and will not
  load by default; a deployment must set
  `window.APP_CONFIG.google_maps_api_key` before `assets/js/api.js` loads. No
  Google Maps key is included.
- The default/demo credentials below must not be used in a public deployment.
  Configure real database credentials and replace demo passwords before
  exposing the application.

## Install and run locally

1. Install XAMPP with Apache, PHP 8.0+, and MySQL/MariaDB.
2. Copy this project into XAMPP's document root, for example:
   `C:\xampp\htdocs\ecom`.
3. Start **Apache** and **MySQL** from the XAMPP control panel.
4. Create an empty database named `techbuzz` using `utf8mb4`.
5. Import [`sql/techbuzz_schema.sql`](sql/techbuzz_schema.sql) into that
   database using phpMyAdmin or the MySQL command-line client. This SQL file
   creates the tables and includes demo data.
6. Configure the database connection (see below).
7. Open `http://localhost/ecom/` in a browser. The admin portal is at
   `http://localhost/ecom/admin/login.html`.

The database mode is configured in `includes/config.php`:

```text
'database_mode' => 0  # Local XAMPP
'database_mode' => 1  # Production InfinityFree
```

The project also supports environment overrides. Set `DATABASE_MODE=0` or
`DATABASE_MODE=1` in the environment used by Apache.

Local overrides:

```text
LOCAL_DB_HOST=127.0.0.1
LOCAL_DB_NAME=techbuzz
LOCAL_DB_USER=root
LOCAL_DB_PASS=<local-password>
```

Production overrides:

```text
PRODUCTION_DB_HOST=sql107.infinityfree.com
PRODUCTION_DB_NAME=if0_43807414_techbuzz
PRODUCTION_DB_USER=if0_43807414
PRODUCTION_DB_PASS=<production-password>
```

These are placeholders, not a `.env` file: the project does not load `.env`
files. Set the variables in Apache/hosting environment variables or update the
corresponding defaults in `includes/config.php`. Never add a real database
password to source control or paste it into chat.

## Seed and reset

`sql/techbuzz_schema.sql` is the schema and seed dump in one file. It includes
sample categories, products, demo accounts, and existing sample order data. It
does not drop existing tables, so import it only into a new, empty `techbuzz`
database.

To reset the demo database:

1. Export a backup first if you need to keep any data.
2. In phpMyAdmin, drop the `techbuzz` database and create it again as an empty
   `utf8mb4` database.
3. Import `sql/techbuzz_schema.sql` again.

Dropping the database permanently deletes all data currently stored in it.

## Customer and admin routes

Customer-facing pages:

- `/` or `/index.html` — storefront home
- `/shop.html` — product catalog
- `/product.html?id=<product-id>` — product details
- `/cart.html` — shopping cart
- `/checkout.html` — checkout
- `/confirmation.html` — order confirmation
- `/account.html` — customer sign-in, registration, and account management

Admin pages:

- `/admin/login.html` — admin sign-in
- `/admin/dashboard.html` — dashboard
- `/admin/products.html` — product management
- `/admin/categories.html` — category management
- `/admin/customers.html` — customer management/moderation
- `/admin/orders.html` — order list
- `/admin/order-details.html?id=<order-id>` — order details

The JSON API is under `/api/`. Customer and cart endpoints are in
`/api/customer/` and `/api/cart/`; checkout and customer order lookup are in
`/api/orders/`. Admin endpoints are grouped under `/api/auth/`,
`/api/dashboard/`, `/api/products/`, `/api/categories/`, `/api/customers/`, and
`/api/orders/`.

## Demo credentials

These accounts are included in the demo SQL data:

| Role | Username / email | Password |
| --- | --- | --- |
| Admin | `admin` | `admin123` |
| Customer | `havencharlespapasin@gmail.com` | `customer123` |

Use these only on a local demo instance.

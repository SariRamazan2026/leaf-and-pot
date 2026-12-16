<p align="center"><img src="images/logo.png" alt="Leaf &amp; Pot logo" width="220"></p>

# 🌱 Leaf & Pot – Plant Shop

An online shop for plants, pots and plant care. It is the final group project of the **CodeFactory Full-Stack Web Development** course (Group 2, December 2026).

Customers can browse plants, filter, search and sort them, save favourites, put them in a cart and order them. Admins manage products, categories, orders and users.

- **Repository:** https://github.com/SariRamazan2026/leaf-and-pot
- **Trello board:** https://trello.com/b/923VURsB/leaf-pot

---

## Contents

1. [Team](#team--group-2)
2. [Features](#features)
3. [Tech](#tech)
4. [Run it locally](#run-it-locally)
5. [Database](#database)
6. [Folder structure](#folder-structure)
7. [Security and data safety](#security-and-data-safety)
8. [Building a page](#building-a-page)
9. [How we worked](#how-we-worked)
10. [Tests and known limitations](#tests-and-known-limitations)
11. [Ideas for later](#ideas-for-later)

---

## Team – Group 2

| Name | Part |
|---|---|
| **Ramazan** (team lead) | Core logic: database + ERD, shared components, register/login/logout, auth guards, cart, checkout, placing and cancelling orders, user management (create, edit, block), profile + password, account wishlist, code reviews and merges |
| **Tanja** | Admin area: admin layout + dashboard, categories, products (create, edit, list, soft delete), image upload, admin orders + status, printable receipt, seed data |
| **Mabinty** | Storefront: colour scheme + global CSS, navbar + footer, home page, shop grid, filter + search, product page with stock info, My orders, responsive design |

---

## Features

### For customers
- **Home page** with banner, the 5 categories and featured plants
- **Shop** with category filter, search (name, category, description) and sorting (price, A–Z, Z–A)
- **Product page** with stock info ("In stock", "Only 2 left", "Out of stock") and a **plant care scale** (care, water, sun from 1 to 5)
- **Register, login, logout** – a blocked account can't log in
- **Wishlist** – the heart on every card saves the plant in **your account** (only when logged in)
- **Cart** – change the quantity or remove items; you can never put more in the cart than is in stock
- **Checkout** – shipping details are filled in from the profile, then a summary page before ordering
- **Place order** – stock check, order and stock update in **one transaction** (all or nothing)
- **Order confirmation** with payment information ("you will receive the bank details by e-mail")
- **My orders** – every customer has their own order numbers (Order #1, #2 …), status labels in colour **and** words
- **Order details** – cancel an order while it is still *pending* (the stock goes back)
- **Printable receipt**
- **Profile** – change your details and your password

### For admins
- **Dashboard** – number of products, orders, pending orders and users, latest orders, low stock
- **Categories** – list with product count, create, edit, delete (only when the category is empty)
- **Products** – create, edit, list, image upload (JPG/PNG/WEBP, checked by content), soft delete + restore, care scale
- **Orders** – list of all orders, details, change the status (pending → processing → shipped → delivered), cancel as a return
- **Users** – list, create, edit (optional new password), block / unblock (an admin can't block themselves)

---

## Tech

- **PHP 8** (plain, no framework) with **mysqli** and prepared statements
- **MySQL / MariaDB**
- **Bootstrap 5.3** + Bootstrap Icons, HTML, CSS (fonts: Lora for headings, Inter for text)
- **WAMP** or **XAMPP** for local development

---

## Run it locally

1. Clone the repo into your server folder:
   - **WAMP:** `C:\wamp64\www`
   - **XAMPP:** `C:\xampp\htdocs`
   ```
   git clone https://github.com/SariRamazan2026/leaf-and-pot.git
   ```
2. Start the server (WAMP icon green, or XAMPP: Apache + MySQL).
3. Open phpMyAdmin (http://localhost/phpmyadmin) → **Import** these 2 files, **in this order**:
   1. `database/leaf_and_pot.sql` – creates the database `leaf_and_pot`, the 7 empty tables and the admin account
   2. `database/seed.sql` – all example data: 5 categories, 30 products (6 per category) and 2 test customers
4. Open http://localhost/leaf-and-pot/ (or the name of your folder).

To start again with fresh data: import both files again (the first file deletes the old tables).

### Test logins

| Role | E-mail | Password |
|---|---|---|
| Admin | `admin@leafpot.test` | `Admin1234` |
| Customer | `lena@example.com` | `Test1234!` |
| Customer | `markus@example.com` | `Test1234!` |

---

## Database

7 tables (see `database/leaf_and_pot.sql`):

| Table | What it stores |
|---|---|
| `users` | customers and admins (`role`), password hash, address, `status` (active / blocked) |
| `categories` | the 5 plant categories (name is unique) |
| `products` | name, description, price, stock, image, featured, `is_active` (soft delete), care / water / sun level (1–5) |
| `cart_items` | what is in each user's cart (one line per product) |
| `wishlist_items` | each user's saved plants (one user + product only once) |
| `orders` | one order: user, date, total, status, shipping address |
| `order_items` | the lines of an order, with the **price at the time of the order** |

Foreign keys protect the data: a product that was ordered can't be deleted (`RESTRICT`), and deleting an order also deletes its lines (`CASCADE`).

---

## Folder structure

```
leaf-and-pot/
├── admin/              admin pages: dashboard, products, categories, orders, users
│   └── components/     admin header + sidebar
├── components/         shared files: db-connect, functions, auth, header, navbar, footer,
│                       badges, cart-helpers, care-scale, validation, upload, add-to-cart
├── css/                style.css (shop), admin.css (admin), print.css (receipt)
├── images/             logo, favicon, banner
│   └── products/       product images (uploads go here too)
├── database/           leaf_and_pot.sql (structure) + seed.sql (example data)
├── docs/               user stories, Git guide, sprint plan, wireframes, test report, photo credits
├── page-template.php   start here for a new page
└── *.php               customer pages: index, shop, product, cart, checkout, orders, profile, wishlist …
```

---

## Security and data safety

| Risk | What we do |
|---|---|
| SQL injection | **Prepared statements** for every query with user input |
| XSS | Everything from the database is printed with `e()` (`htmlspecialchars`) |
| Passwords | Saved with `password_hash()`, checked with `password_verify()` |
| Pages without permission | `require_login()` and `require_admin()` at the top of every protected page |
| Blocked users / changed roles | `refresh_logged_in_user()` checks the database on every protected page and logs blocked users out |
| Someone else's data | Every query on user data has `user_id = ?` from the session in the `WHERE` |
| Two people buy the last plant | Transaction + `SELECT … FOR UPDATE` lock + `stock >= ?` check – stock can never go below 0 |
| Price changes during checkout | The summary remembers the total; if it changed, the order is stopped and the customer is told |
| Wrong form data | Every field is checked again on the server (names, city, ZIP, street, e-mail, password) |
| Sending a form twice (F5) | Post/Redirect/Get after every save |
| Forms from other websites | Session cookie with `HttpOnly` and `SameSite=Lax` |
| Deleting products | Soft delete (`is_active = 0`) – old orders stay complete |

---

## Building a page

Copy **`page-template.php`**, rename it, and build from there. The order at the top matters:

```php
<?php
require_once __DIR__ . '/components/functions.php';   // 1. always first
require_once __DIR__ . '/components/db-connect.php';  // 2. database
// require_once __DIR__ . '/components/auth.php';     // only for protected pages
// require_login();   or   require_admin();

// 3. page logic: read data, handle the form, redirect …

$page_title = "Shop";
require_once __DIR__ . '/components/header.php';      // 4. then the HTML
require_once __DIR__ . '/components/navbar.php';
?>
<main class="container my-4"> … </main>
<?php require_once __DIR__ . '/components/footer.php'; ?>
```

In `admin/` use `__DIR__ . '/../components/…'` instead.

### Helpers you can use everywhere

| Helper | What it does | Example |
|---|---|---|
| `BASE_URL` | Web path of the project – use it for **every** link, image and CSS file | `<a href="<?= BASE_URL ?>shop.php">` |
| `e($value)` | Safe output in HTML (always use it when you print data) | `<?= e($product['name']) ?>` |
| `clean($value)` | Cleans form input (trim, remove tags, escape) | `$name = clean($_POST['name']);` |
| `format_price($price)` | Shows a price the same way everywhere | `format_price(29.9)` → `29.90 €` |
| `set_flash($type, $text)` | Message shown once on the next page. Types: `success`, `danger`, `warning`, `info` | `set_flash('success', 'Product saved.');` |
| `redirect($page)` | Go to another page and stop | `redirect('admin/products.php');` |
| `is_logged_in()` / `is_admin()` | Who is visiting? | `<?php if (is_admin()): ?> … <?php endif; ?>` |
| `require_login()` / `require_admin()` | Protect a page | cart, checkout, orders, profile / every page in `admin/` |
| `product_card($p)` | One product card (home, shop, wishlist) | `<?= product_card($p) ?>` |
| `stock_badge($stock)` / `status_badge($status)` | Stock and order status labels | `<?= status_badge($order['status']) ?>` |
| `valid_name()`, `valid_city()`, `valid_zip()`, `valid_street()` | Address checks (with `PATTERN_*` and `MSG_*` in `components/validation.php`) | `if (!valid_zip($zip)) …` |

**Session after login:** `$_SESSION['user_id']`, `$_SESSION['role']` (`user` / `admin`), `$_SESSION['first_name']`

**Database example:**
```php
$stmt = mysqli_prepare($connect, "SELECT * FROM products WHERE id = ? AND is_active = 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
```

---

## How we worked

### Planning
- **30 user stories** with acceptance criteria (10 per person): [`docs/USER_STORIES.md`](docs/USER_STORIES.md)
- **Wireframes** for the shop and the admin area: [`docs/wireframes/`](docs/wireframes/)
- **3 sprints** – sprint plan: [`docs/sprint-plan.pdf`](docs/sprint-plan.pdf)
- **Trello board** with 66 cards: who · story ID · what, a "Done when" checklist and a due date on every card: https://trello.com/b/923VURsB/leaf-pot
- **Stand-ups** three times a week (Mon / Wed / Fri evening), with minutes in one shared document

### Git
**Never push to `main`.** One Trello card = one branch = one pull request. Full guide: [`docs/GIT_GUIDE.md`](docs/GIT_GUIDE.md)

1. `git checkout main` and `git pull`
2. `git checkout -b feature/<what-you-build>`, e.g. `feature/cart`
3. Commit small steps with clear messages, then `git push -u origin feature/…`
4. Open a **pull request** with the story ID and add a reviewer
5. Ramazan reviews and merges (his own pull requests are reviewed by a teammate)
6. Back to `main`, `git pull`, next card

---

## Tests and known limitations

We tested edge cases with real requests on a fresh database: two buyers taking the last plant at the same moment, stock changes during checkout, deleting a product while its order is shipped, blocked users, and more.
**40 tests, 37 passed.** The full report is in [`docs/TEST_REPORT.md`](docs/TEST_REPORT.md).

Still open (all low risk):
- **F5** – the admin can set an order status backwards (e.g. delivered → processing)
- **F6** – a user who is blocked while logged in still sees "Hello, name" on public pages until their next action
- **F7** – no limit on wrong passwords at login

---

## Ideas for later

- Online payment (e.g. Stripe or PayPal) instead of bank transfer
- Real e-mails: order confirmation, payment details, "password forgotten"
- Product reviews and ratings
- More product photos per plant and a care guide page
- Discount codes and free shipping from a minimum order
- Fix F5–F7 (status only forwards, logout on every page after a block, login limit)

---

## Credits

Product photos: free images from [Pexels](https://www.pexels.com/) – see [`docs/PHOTO_CREDITS.md`](docs/PHOTO_CREDITS.md).

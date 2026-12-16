# 🌱 Leaf & Pot – Plant Shop

An online shop for plants, pots and plant care. It's the final group project of the CodeFactory Full Stack Web Development course.

Customers can browse plants, filter and search, put them in a cart and order them. Admins manage products, categories, orders and users.

## Team – Group 2

| Name | Part |
|---|---|
| **Ramazan** (team lead) | Core logic: database, register/login, cart, checkout, orders, user management, reviews |
| **Tanja** | Admin catalog: dashboard, products, image upload, categories, admin orders |
| **Mabinty** | Storefront: design/CSS, home, shop, filter, search, product page, my orders, profile |

## Tech

- PHP (plain, no framework) + MySQL
- Bootstrap 5, HTML, CSS, a little JavaScript
- XAMPP for local development

## Run it locally

1. Clone the repo into your server folder:
   - **WAMP:** `C:\wamp64\www` (any subfolder works too)
   - **XAMPP:** `C:\xampp\htdocs`
2. Start the server (WAMP icon green / XAMPP: Apache + MySQL)
3. Open phpMyAdmin (http://localhost/phpmyadmin) → **Import** these 2 files, in this order:
   1. `database/leaf_and_pot.sql` – creates the database `leaf_and_pot` and the empty tables
   2. `database/seed.sql` – all example data: 5 categories, 30 products, 2 test users
   (to start again: import both files again)
4. Open http://localhost/leaf-and-pot/ (or your subfolder path)

**Test logins:**
- Admin: `admin@leafpot.test` / `Admin1234`
- Customer: `lena@example.com` / `Test1234!`
- Customer: `markus@example.com` / `Test1234!`

## Folder structure

```
leaf-and-pot/
├── admin/            admin pages (dashboard, products, categories, orders, users)
├── components/       shared files: db-connect, functions, auth, header, navbar, footer
├── css/              style.css
├── js/               small scripts (form checks)
├── images/products/  product images (uploads go here too)
├── database/         leaf_and_pot.sql (export of the database)
├── docs/             user stories, sprint plan, wireframes
└── *.php             customer pages (index, shop, product, cart, checkout, orders, profile …)
```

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
| `BASE_URL` | Web path of the project – use it for **every** link, image and CSS file, so paths work on every computer and from `admin/` | `<a href="<?= BASE_URL ?>shop.php">` |
| `clean($value)` | Cleans form input (trim, remove tags, escape) | `$name = clean($_POST['name']);` |
| `format_price($price)` | Shows a price the same way everywhere | `format_price(29.9)` → `29.90 €` |
| `set_flash($type, $text)` | Message shown once on the next page (the navbar shows it). Types: `success`, `danger`, `warning`, `info` | `set_flash('success', 'Product saved.');` |
| `redirect($page)` | Go to another page and stop | `redirect('admin/products.php');` |
| `is_logged_in()` / `is_admin()` | Who is visiting? (e.g. show or hide a button) | `<?php if (is_admin()): ?> … <?php endif; ?>` |
| `require_login()` | Page only for logged-in users – others go to the login page | cart, checkout, orders, profile |
| `require_admin()` | Page only for admins – visitors go to login, users go to the shop | every page in `admin/` |

**Session after login:** `$_SESSION['user_id']`, `$_SESSION['role']` (`user` / `admin`), `$_SESSION['first_name']`

**Database:** always use **prepared statements** for anything that comes from the user:
```php
$stmt = mysqli_prepare($connect, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
```

## How we work with Git

1. **Never work directly on `main`.**
2. Before you start: switch to `main` and click **Fetch / Pull origin**.
3. Create a branch for your task: `feature/<what-you-build>`, e.g. `feature/categories`.
4. Commit small steps with clear messages, e.g. `Add category list page`.
5. Push the branch and open a **pull request** on GitHub.
6. Ramazan reviews it and merges it into `main`.
7. Then switch back to `main`, pull, and start the next branch.

## Planning

- User stories: [`docs/USER_STORIES.md`](docs/USER_STORIES.md)
- Git guide: [`docs/GIT_GUIDE.md`](docs/GIT_GUIDE.md)
- Sprint plan: [`docs/sprint-plan.pdf`](docs/sprint-plan.pdf)
- Wireframes: [`docs/wireframes/`](docs/wireframes/)
- Trello board: https://trello.com/b/923VURsB/leaf-pot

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

1. Clone the repo into `xampp/htdocs/` (GitHub Desktop: *File → Clone repository*)
2. Start **Apache** and **MySQL** in XAMPP
3. Open phpMyAdmin and import `database/leaf_and_pot.sql`
4. Open http://localhost/leaf-and-pot/

Test logins will be added here once the seed data exists.

## Folder structure

```
leaf-and-pot/
├── admin/            admin pages (dashboard, products, categories, orders, users)
├── components/       shared files: db-connect.php, header, navbar, footer, functions.php
├── css/              style.css
├── js/               small scripts (form checks)
├── images/products/  product images (uploads go here too)
├── database/         leaf_and_pot.sql (export of the database)
├── docs/             user stories, sprint plan, wireframes
└── *.php             customer pages (index, shop, product, cart, checkout, orders, profile …)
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
- Sprint plan: [`docs/sprint-plan.pdf`](docs/sprint-plan.pdf)
- Wireframes: [`docs/wireframes/`](docs/wireframes/)
- Trello board: https://trello.com/b/923VURsB/leaf-pot

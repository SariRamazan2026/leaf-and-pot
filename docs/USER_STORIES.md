# Leaf & Pot – User Stories

Final project · Full Stack Web Development · Group 2 (Ramazan, Tanja, Mabinty)

Leaf & Pot is an online plant shop. Users browse plants, add them to a cart and place orders. Admins manage products, categories, stock, orders and users.

## How to read this file

- Format: *As a [who], I want [what], so that [why].*
- **Acceptance criteria** say when a story is done. A story is only finished when every criterion is checked.
- IDs match the cards on our Trello board: **US-R** = core logic, **US-A** = admin catalog, **US-S** = storefront.

## Roles

- **Visitor** – not logged in. Can browse, filter, search and view products.
- **User** – logged in with role `user`. Can use the cart, place and cancel orders, and edit the profile.
- **Admin** – logged in with role `admin`. Can open the admin panel.

## Personas

- **Lena, 27 – first-time plant parent.** Wants plants that are hard to kill. Needs clear care info and a quick checkout.
- **Markus, 41 – balcony gardener.** Wants to find pots and herbs fast every spring. Needs search, category filter and order history.
- **Sophie, 35 – shop owner (admin).** Wants correct stock and orders shipped on time. Needs one admin panel for products, orders and users.

## Rules for the whole project

- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- All queries with user input use prepared statements. All user data is shown with `htmlspecialchars()`.
- Forms are checked in the browser **and** on the server.
- Users can only see and change their own cart, orders and profile. Admin pages check the role first.
- Products are never deleted, only hidden (`is_active` = false), so old orders stay complete.
- "Low stock" means **5 or fewer** items (used for "Only X left" and the admin dashboard).
- Prices are shown as **29.90 €**.
- Every page works on mobile, tablet and desktop.

## Overview

| ID | Story | Owner | Sprint |
|---|---|---|---|
| US-R01 | Register | Ramazan | 1 |
| US-R02 | Log in and log out | Ramazan | 1 |
| US-R03 | Protect the admin pages | Ramazan | 1 |
| US-R04 | Add a product to the cart | Ramazan | 2 |
| US-R05 | View and change the cart | Ramazan | 2 |
| US-R06 | Checkout and order summary | Ramazan | 2 |
| US-R07 | Place an order | Ramazan | 2 |
| US-R08 | Cancel a pending order | Ramazan | 2 |
| US-R09 | Manage users | Ramazan | 3 |
| US-R10 | Block and unblock users | Ramazan | 3 |
| US-A01 | View the dashboard | Tanja | 3 |
| US-A02 | Create a product | Tanja | 2 |
| US-A03 | Edit a product | Tanja | 2 |
| US-A04 | Delete a product | Tanja | 2 |
| US-A05 | Upload a product image | Tanja | 2 |
| US-A06 | Manage stock | Tanja | 2 |
| US-A07 | Create and edit categories | Tanja | 1 |
| US-A08 | Delete a category | Tanja | 1 |
| US-A09 | View orders | Tanja | 2 |
| US-A10 | Update the order status | Tanja | 2 |
| US-S01 | Home page | Mabinty | 2 |
| US-S02 | Browse all products | Mabinty | 1 |
| US-S03 | Filter by category | Mabinty | 2 |
| US-S04 | Search | Mabinty | 2 |
| US-S05 | Product detail page | Mabinty | 1 |
| US-S06 | Stock information | Mabinty | 1 |
| US-S07 | My orders | Mabinty | 2 |
| US-S08 | Order details | Mabinty | 2 |
| US-S09 | Edit profile | Mabinty | 3 |
| US-S10 | Change password | Mabinty | 3 |

---

## Core logic (Ramazan)

**For all stories:** Forms are checked in the browser and on the server. Users can only see and change their own cart and orders.

### US-R01 · Register

As a visitor, I want to create an account, so that I can shop and see my orders.

**Acceptance criteria:**
- The form has first name, last name, email, password and confirm password.
- All fields are required. The email must be valid and the password must have at least 8 characters.
- If the email already exists, an error message is shown and nothing is saved.
- The password is saved hashed with `password_hash()`, never as plain text.
- A new account gets the role "user" and the status "active".
- After registering, the user is logged in and sent to the shop.

### US-R02 · Log in and log out

As a user, I want to log in and log out, so that only I can use my account.

**Acceptance criteria:**
- The user logs in with email and password. The password is checked with `password_verify()`.
- If the email or password is wrong, one general error message is shown (it does not say which one is wrong).
- After logging in, the user's id and role are saved in the session.
- Users are sent to the shop, admins are sent to the admin dashboard.
- The navbar shows "Hello, [first name]" and a Logout button.
- Logout ends the session and sends the user to the home page.

### US-R03 · Protect the admin pages

As an admin, I want only admins to open the admin pages, so that users cannot change products, orders or other users.

**Acceptance criteria:**
- Every admin page checks that the logged-in user has the role "admin".
- If nobody is logged in, the visitor is sent to the login page.
- If a user without the admin role opens an admin URL, they are sent back to the shop.
- The check is in one shared file, so every admin page uses the same rule.

### US-R04 · Add a product to the cart

As a user, I want to add a product to my cart, so that I can buy it later in one order.

**Acceptance criteria:**
- The product detail page has a quantity field and an "Add to cart" button.
- Only logged-in users can add to the cart. Visitors are asked to log in first.
- If the product is already in the cart, the quantity goes up instead of adding a second line.
- The quantity in the cart can never be more than the stock.
- If the stock is 0, the button is disabled and "Out of stock" is shown.
- After adding, a success message is shown.

### US-R05 · View and change the cart

As a user, I want to see and change my cart, so that I order exactly what I want.

**Acceptance criteria:**
- Each line shows the image, name, unit price, quantity and line total.
- The cart total is shown at the bottom.
- The user can change the quantity. It must be at least 1 and not more than the stock.
- Each line has a Remove button.
- If the cart is empty, a message and a link back to the shop are shown.

### US-R06 · Checkout and order summary

As a user, I want to enter my shipping details and check a summary, so that I know what I am ordering before I confirm.

**Acceptance criteria:**
- The checkout form is filled in with the name and address from the user's profile and can be changed.
- Shipping name, address, city and zip are required.
- The summary shows all products, quantities, prices, the total and the shipping address.
- The "Place order" button is only on the summary page.
- An empty cart cannot go to checkout.

### US-R07 · Place an order

As a user, I want to place my order, so that the shop can send me my products.

**Acceptance criteria:**
- Before saving, the stock is checked again for every product. If a product is no longer available or no longer active, an error message names it and nothing is saved.
- The total and all prices are calculated on the server from the database, never taken from the form.
- The order is saved with the status "pending", the date, the shipping details and the total.
- Each product is saved in the order items with the price at the time of the order.
- The stock of each product goes down by the ordered quantity.
- The cart is emptied and a confirmation page shows the order number.
- Either all of these steps work or none of them are saved (database transaction).

### US-R08 · Cancel a pending order

As a user, I want to cancel an order that is still pending, so that I can change my mind.

**Acceptance criteria:**
- The Cancel button is only shown for the user's own orders with the status "pending".
- The user must confirm before the order is cancelled.
- The status changes to "cancelled" and the stock of every product goes back up.
- Orders that are processing, shipped or delivered cannot be cancelled. The server checks this too.
- A user cannot cancel another user's order, for example by changing the id in the URL.

### US-R09 · Manage users

As an admin, I want to see, create and edit users, so that I can help users and add other admins.

**Acceptance criteria:**
- The user list shows the name, email, role and status of every user.
- The admin can create a user with first name, last name, email, password and role.
- The admin can edit a user's name, email and role. The password only changes if a new one is entered.
- Two users cannot have the same email. If it already exists, an error message is shown.
- An admin cannot remove their own admin role.

### US-R10 · Block and unblock users

As an admin, I want to block and unblock users, so that I can stop misuse without deleting any data.

**Acceptance criteria:**
- Each user in the list has a Block or Unblock button, depending on their status.
- An admin cannot block their own account.
- A blocked user cannot log in and sees the message "Your account has been blocked".
- The orders of a blocked user stay in the database.
- After unblocking, the user can log in again.

---

## Admin catalog (Tanja)

**For all stories:** Only logged-in users with the role "admin" can open these pages. Forms are checked in the browser and on the server.

### US-A01 · View the dashboard

As an admin, I want to see the most important numbers on one page, so that I know what is going on in the shop.

**Acceptance criteria:**
- The dashboard shows the number of active products and their total stock.
- It shows the number of all orders, pending orders and users.
- It shows the 5 latest orders, newest first, with order number, user, total and status.
- It lists active products with 5 or fewer items in stock.

### US-A02 · Create a product

As an admin, I want to add a new product, so that users can buy it in the shop.

**Acceptance criteria:**
- The form has name, description, price, stock, category, image and "Featured product".
- Name, description, price, stock and category are required. The image is optional.
- The price must be greater than 0.
- If something is wrong, an error message is shown and nothing is saved.
- After saving, a success message is shown and the product is in the product list.

### US-A03 · Edit a product

As an admin, I want to edit a product, so that its information is always correct.

**Acceptance criteria:**
- The form already shows the saved product data.
- The same rules as for creating a product are used.
- After saving, the new data is shown in the product list and in the shop.
- The unit price in old orders does not change.

### US-A04 · Delete a product

As an admin, I want to delete a product, so that users can no longer buy it.

**Acceptance criteria:**
- The admin must confirm before the product is deleted.
- The product stays in the database, but `is_active` is set to false.
- The product is no longer shown in the shop and cannot be ordered.
- Old orders still show the product.

### US-A05 · Upload a product image

As an admin, I want to upload a product image, so that users can see what they are buying.

**Acceptance criteria:**
- Only JPG, PNG and WEBP images up to 2 MB are allowed.
- If the file is not allowed, an error message is shown and the file is not saved.
- Each uploaded image gets a unique file name, so it does not replace another image.
- The image is shown in the product list and in the shop.
- If no new image is chosen when editing, the old image stays.

### US-A06 · Manage stock

As an admin, I want to set and update the stock of a product, so that users cannot order more than we have.

**Acceptance criteria:**
- The product list shows the current stock of each product.
- The admin can change the stock in the product form.
- Stock must be a whole number and cannot be less than 0.
- After saving, the new stock is shown in the product list and used in the shop.

### US-A07 · Create and edit categories

As an admin, I want to create and edit categories, so that users can find products more easily.

**Acceptance criteria:**
- The category list shows the name and number of products for each category.
- The category name is required and can have up to 100 characters.
- Two categories cannot have the same name. If the name already exists, an error message is shown.
- After saving, the category can be chosen in the product form.

### US-A08 · Delete a category

As an admin, I want to delete a category that has no products, so that the category list stays clean.

**Acceptance criteria:**
- The admin must confirm before the category is deleted.
- A category can only be deleted if it has no products. Products with `is_active` set to false also count.
- If the category still has products, an error message is shown and nothing is deleted.
- After deleting, a success message is shown and the category is no longer in the list.

### US-A09 · View orders

As an admin, I want to see all orders and their details, so that I know what to send and where to send it.

**Acceptance criteria:**
- The list shows the order number, date, user, total and status of every order.
- The newest orders are shown first.
- The "View" button opens the order details.
- The details show the shipping name and address, the user's email and the current status.
- They also show each product's quantity, unit price and subtotal, and the order total.

### US-A10 · Update the order status

As an admin, I want to update the status of an order, so that users know what is happening with their order.

**Acceptance criteria:**
- The admin can choose processing, shipped or delivered.
- The server does not accept any other status.
- Cancelled orders cannot be changed, because their items are already back in stock.
- After saving, a success message is shown, and the user can see the new status in "My orders".

---

## Storefront (Mabinty)

**For all stories:** Only active products (`is_active` = true) are shown in the shop. Forms are checked in the browser and on the server. Every page works on mobile, tablet and desktop without scrolling sideways.

### US-S01 · Home page

As a visitor, I want to see featured plants and categories on the home page, so that I can start browsing quickly.

**Acceptance criteria:**
- The home page shows a welcome banner with a "Shop now" button.
- Featured plants (`is_featured` = true) are shown with image, name and price.
- All categories from the database are shown as links.
- Clicking a category opens the shop filtered to that category.
- The page works without login.
- If there are no featured plants, the section is hidden.

### US-S02 · Browse all products

As a visitor, I want to see all products in the shop, so that I can find what I like.

**Acceptance criteria:**
- Every active product is shown as a card with image, name, category and price.
- Products with stock 0 show "Out of stock".
- Clicking a card opens the product detail page.
- If a product has no image, a default image is shown.

### US-S03 · Filter by category

As a user, I want to filter products by category, so that I can find pots and herbs fast.

**Acceptance criteria:**
- All categories from the database can be selected.
- Only products of the chosen category are shown.
- "All" resets the filter.
- The chosen category is highlighted.
- An invalid category in the URL does not cause an error. All products are shown instead.

### US-S04 · Search

As a user, I want to search by name or category, so that I can find a product without scrolling.

**Acceptance criteria:**
- The search finds products whose name or category contains the search word ("mint" finds Mint, "herbs" finds all herbs).
- Upper and lower case do not matter.
- If nothing matches, the message "No plants found" is shown.
- Search and category filter can be used together.
- The search word stays in the search field.
- The search uses a prepared statement, so special characters cannot break the query.

### US-S05 · Product detail page

As a first-time plant parent, I want to see clear care info, so that I can choose plants that are hard to kill.

**Acceptance criteria:**
- The page shows photo, name, category, price, description and availability.
- The description states the light and water needs.
- The page has a quantity field and an "Add to cart" button.
- If the visitor is not logged in, "Add to cart" sends them to the login page.
- A product that does not exist or is not active shows "Product not found".
- A "Back to shop" link returns to the product list.

### US-S06 · Stock information

As a user, I want to see if a product is in stock, so that I know if I can buy it.

**Acceptance criteria:**
- The product page shows "In stock", "Only X left" (5 or fewer) or "Out of stock".
- If the stock is 0, the "Add to cart" button is disabled.
- The quantity field cannot go above the stock.
- Product cards in the shop also show "Out of stock" when the stock is 0.

### US-S07 · My orders

As a user, I want to see my order history, so that I can check what I ordered and its status.

**Acceptance criteria:**
- Only logged-in users can open the page. Visitors are sent to the login page.
- Only the user's own orders are shown.
- Each order shows order number, date, total and status (pending, processing, shipped, delivered, cancelled), each with its own label.
- The newest order is on top.
- Each order has a "Details" button.
- If there are no orders yet, a message and a link to the shop are shown.

### US-S08 · Order details

As a user, I want to open one of my orders, so that I can see exactly what is in it.

**Acceptance criteria:**
- The page shows order number, date, status and shipping details.
- Each item shows name, quantity, price per item (the price at the time of the order) and subtotal, plus the order total.
- Products that were removed from the shop are still shown in the order.
- A pending order shows a "Cancel order" button (the cancel logic is in US-R08).
- A user cannot open another user's order, for example by changing the id in the URL. "Order not found" is shown.

### US-S09 · Edit profile

As a user, I want to edit my profile, so that my shipping details are correct at checkout.

**Acceptance criteria:**
- The form is filled in with the saved first name, last name, email, address, city and zip.
- First name, last name and email are required. The email must be valid.
- If the email already belongs to another user, an error message is shown and nothing is saved.
- After saving, a success message is shown and the navbar shows the new name.
- Users can only edit their own profile.

### US-S10 · Change password

As a user, I want to change my password, so that my account stays safe.

**Acceptance criteria:**
- The form asks for the current password, a new password and the new password again.
- The current password must be correct (checked with `password_verify()`).
- The new password must have at least 8 characters and both new passwords must match.
- The new password is saved hashed with `password_hash()`.
- After saving, a success message is shown.

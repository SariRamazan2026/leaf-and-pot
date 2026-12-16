# Leaf & Pot – Edge-Case Test Report

**Date:** 16.12.2026 · **Tested by:** Ramazan (with Claude)

**First run: 39 tests, 32 passed, 7 findings (1 high, 3 medium, 3 low).**
**After the fixes (push `feature/test-fixes`): 40 tests, 37 passed – F1 to F4 are fixed, only the 3 low findings are left.** See section 5.

**Version tested:** `main` at PR #38 (sort A–Z, one seed file, plant care scale) **plus push 7** (logo + layout). Push 7 only changes the look, not the logic.

**How we tested:** every test is a real request to the real pages, logged in as real accounts, on a fresh database (`leaf_and_pot.sql` + `seed.sql`) for each group. To make "at the same moment" really happen at the same moment, the PHP server ran with **8 workers in parallel**, and the buyers' clicks were fired at once (thread barrier). The test script (Python) was run outside the project and is not part of the repo.

> **Proof that the race tests are real:** we also ran the "last plant" test on a copy of the shop with the `FOR UPDATE` lock removed and a 0.3 s delay added. Then the two buyers collided in **13 of 15** rounds: only the second safety net (`… AND stock >= ?`) stopped the overselling, and the customer saw "Sorry, something went wrong". With our real code: **15 of 15** rounds gave a clean "only 0 left in stock" message. So the shop has **two layers** of protection, and both work.

---

## 1. Your four questions – short answers

| Question | Answer | Result |
|---|---|---|
| **Two accounts buy the last plant at the same moment** | Exactly one order is placed. The other buyer gets *"Your order was not placed: only 0 of Basil left in stock. Please check your cart."* Stock goes to 0, never −1. Tested 25 times in a row, plus 10 buyers for 5 plants → exactly 5 orders. | ✅ Pass |
| **The stock gets lower while someone is buying** | If the admin lowers the stock below what the customer wants, the order is refused with a clear message and the cart is kept. Saving the admin product form used to put sold plants back into stock (F1) – **fixed**: the form now only saves the change the admin typed. | ✅ Pass (after fix) |
| **A product is deleted while its order is being shipped** | "Delete" only hides the product (soft delete). The shipped order keeps the name, quantity and price on My orders, the receipt and the admin page, with the note "no longer in the shop". A real `DELETE` in phpMyAdmin is refused by the database (foreign key). The admin can still cancel it as a return: the stock goes back, and the product stays hidden. | ✅ Pass |
| **A blocked account tries to log in** | Refused with *"Your account has been blocked. Please contact us."* After "Unblock" the login works again. Someone blocked **while logged in** is thrown out on the next action (cart, checkout, place order…), and no order goes through. Small detail: public pages still say "Hello, Lena" until that next action (finding F6). | ✅ / ⚠️ F6 |

---

## 2. Findings (what should be fixed)

| # | Severity | Finding | Where | Status |
|---|---|---|---|---|
| F1 | 🔴 High | Saving the admin product form can **undo sales** (stock goes back up) | `admin/product-form.php` | ✅ fixed |
| F2 | 🟠 Medium | A price change between the order summary and "Place order" is charged **without telling the customer** | `order-place.php` | ✅ fixed |
| F3 | 🟠 Medium | Customer cancel + admin "shipped" at the same moment → order **shipped AND back in stock** | `admin/order-status.php` | ✅ fixed |
| F4 | 🟠 Medium | No protection against **forms from other websites** (CSRF): no SameSite cookie, no tokens | `components/functions.php` | ✅ fixed (SameSite) |
| F5 | 🟡 Low | The admin can set the status **backwards** (delivered → processing) | `admin/order-status.php` | open |
| F6 | 🟡 Low | A blocked user still sees "Hello, Lena" on **public** pages until the next action | `components/navbar.php` | open |
| F7 | 🟡 Low | **No limit on wrong passwords** (30 tries in a row, no slowdown) | `login.php` | open |

### F1 🔴 Saving the product form puts sold plants back into stock
**What we did:** the admin opens *Edit Pothos* (stock 15). Lena buys 5 (stock is now 10). The admin only changes the description and clicks Save.
**What happened:** the stock is **15** again. The 5 plants Lena bought count as "in stock" again, so the shop can sell plants it does not have.
**Why:** the form sends back the stock number it showed when it was opened, and `UPDATE products SET … stock = ?` overwrites the newer number.
**Fix idea:** remember the stock that was shown (a hidden field `stock_loaded`) and only add the **difference** the admin typed:
```php
// admin typed 15, form was opened with 15 → difference 0 → sales in between stay
$stock_change = (int) $stock_value - (int) $_POST['stock_loaded'];
// SQL: SET stock = GREATEST(0, stock + ?)   with $stock_change
```

### F2 🟠 Price change between the summary and "Place order"
**What we did:** Lena has 2 × Pothos and is on the summary page (total **29.80 €**). The admin changes the price to 24.90 €. Lena clicks "Place order".
**What happened:** the order is saved with **49.80 €**. She sees the new total only on the success page.
**Good:** prices always come from the database, never from the form. We also tested a fake total of 0.01 €, and it was ignored.
**Fix idea:** save the total shown on the summary in the session, and compare it in `order-place.php`:
```php
if (round($total, 2) !== round($_SESSION['checkout_total'], 2)) {
    mysqli_rollback($connect);
    set_flash('warning', 'A price changed. Please check the new total and confirm again.');
    redirect('checkout-summary.php');
}
```

### F3 🟠 Cancel and "shipped" at the same moment
**What we did:** we started a customer cancel that holds the order lock, and while it was running, the admin set the order to *shipped*.
**What happened:** the final status is **shipped**, but the stock was also given back. So the plants are on their way **and** counted in stock.
**Why:** `order-status.php` reads the status without a lock, checks "not cancelled", and only then updates. The cancel happens in between. This is very rare (it needs the same second), but the data is wrong afterwards.
**Fix (one line + a check):**
```php
$stmt = mysqli_prepare($connect, "UPDATE orders SET status = ? WHERE id = ? AND status <> 'cancelled'");
// … execute …
if (mysqli_stmt_affected_rows($stmt) === 0) { set_flash('danger', 'This order was cancelled in the meantime.'); }
```

### F4 🟠 Forms from other websites (CSRF)
**What we found:** the session cookie is sent without `SameSite`, and the forms have no secret token. Chrome and Edge protect users anyway (they treat the cookie as *Lax* by default). Firefox and Safari may send it, so a fake website could submit, for example, "cancel order" or "add to cart" for a logged-in customer.
**Quick fix (one line in `functions.php`, before `session_start()`):**
```php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
```
**Full fix:** a CSRF token in every POST form. This is already on our "next sprints" slide.

### F5 🟡 Status can go backwards
A *delivered* order can be set back to *processing* (any of processing / shipped / delivered can be chosen at any time).
**Fix idea:** only allow the next steps, e.g. `pending → processing → shipped → delivered`, by comparing positions in a list.

### F6 🟡 Blocked user still looks logged in on public pages
After being blocked, Lena still sees "Hello, Lena" on home / shop / product pages. Every **action** logs her out (tested: cart, place order, wishlist), so she can't do anything. It just looks odd.
**Fix idea:** in `navbar.php`, if someone is logged in, call `refresh_logged_in_user()` (one small query per page).

### F7 🟡 No limit on wrong passwords
30 wrong passwords in a row were all answered right away.
**Fix idea:** count failed logins per account (2 columns: `failed_logins`, `locked_until`) and lock the login for 5 minutes after 5 wrong tries.

---

## 3. Everything that passed (32 tests)

### Buying at the same time
| Test | Result |
|---|---|
| 2 accounts buy the **last** plant (stock 1) at the same moment – 25 rounds | ✅ always exactly 1 order, stock 0 |
| 10 accounts buy 1 each at the same moment, only 5 in stock | ✅ exactly 5 orders, stock 0 |
| 2 accounts want 2 each, only 3 in stock (each fits alone, not both) | ✅ 1 order, stock 1 |
| Same customer clicks "Place order" twice (double click / two tabs) | ✅ only 1 order |

### Changes while someone is buying
| Test | Result |
|---|---|
| Admin lowers the stock 15 → 1, customer wants 3 and is on the summary | ✅ refused: *"only 1 of Pothos left in stock"*, cart kept |
| Admin hides a product that is in a customer's cart | ✅ refused: *"Mint is no longer available"* |
| Price changes **after** an order was placed | ✅ old order keeps 14.90 € (product now 99.00 €) |

### Product deleted while being shipped
| Test | Result |
|---|---|
| Admin deletes a product that is in a **shipped** order | ✅ gone from the shop; order details, receipt and admin page still show it ("no longer in the shop") |
| Really delete it in phpMyAdmin (`DELETE FROM products`) | ✅ refused by the foreign key (`ON DELETE RESTRICT`) |
| Customer tries to cancel the shipped order | ✅ refused: *"Only pending orders can be cancelled"* |
| Admin cancels it as a return after the product was deleted | ✅ stock back, product stays hidden |
| Admin deletes the category of the hidden product | ✅ refused: *"This category still has products"* |

### Blocked accounts and roles
| Test | Result |
|---|---|
| Blocked account logs in | ✅ refused with a message |
| Same account after "Unblock" | ✅ can log in again |
| Blocked on the summary page, then clicks "Place order" | ✅ no order, logged out |
| Blocked, old session tries add to cart / wishlist | ✅ logged out, nothing added |
| Admin tries to block their own account | ✅ refused |
| An admin loses the admin role while logged in | ✅ the next admin page is refused (sent to the shop) |

### Cancelling
| Test | Result |
|---|---|
| Customer clicks "Cancel order" twice at the same moment | ✅ stock goes back only once |
| Admin cancels an order the customer already cancelled | ✅ refused, stock unchanged |

### Fake input and other people's data
| Test | Result |
|---|---|
| Add to cart with quantity −1, 0, 1.5, abc, 999999, empty | ✅ all refused |
| Change cart quantity to −5, 0, 2.5, 99999 | ✅ all refused |
| Fake total / price (0.01 €) sent with "Place order" | ✅ ignored, real price used |
| Add an out-of-stock plant by sending the form anyway | ✅ refused |
| Checkout / place order with an empty cart | ✅ sent back, no order |
| Markus opens / cancels Lena's order by changing the id in the URL | ✅ "Order not found" on details, success page and receipt; cancel refused |
| Customer and visitor open the 6 admin pages by URL | ✅ all redirected (customer → shop, visitor → login) |
| The 7 "action" pages opened with a link (GET) instead of the form | ✅ nothing changes (POST only) |

### Security
| Test | Result |
|---|---|
| SQL injection in search, category, sort and product id | ✅ safe (prepared statements + sort whitelist), tables intact |
| `<script>` in the search box / as a first name | ✅ shown as text / refused by the name rules |
| Session id after login (session fixation) | ✅ a new id (`session_regenerate_id`) |
| A PHP file renamed to `shell.jpg` uploaded as a product image | ✅ refused (`getimagesize()` checks the real file) |

---

## 4. For the presentation

These results are good answers if the mentors ask *"What happens if…?"*:
- **"Two people buy the last plant?"** → `FOR UPDATE` locks the product rows inside a transaction, the second buyer waits and then sees stock 0. Extra safety net: `UPDATE … WHERE stock >= ?`. Tested with 10 buyers at once.
- **"What if a product is deleted?"** → we never really delete: soft delete (`is_active = 0`) + the foreign key `RESTRICT` + `unit_price` saved in every order line.
- **"What if the admin blocks someone who is logged in?"** → `require_login()` checks the database on every protected page, so the next action logs them out.
- **Honest "what we would improve":** F1–F4 above, which fit well on the *Next sprints* slide.

---

## 5. Retest after the fixes (16.12.2026, same script, 40 tests)

| # | Fix | Retest result |
|---|---|---|
| F1 | The product form sends the stock it showed (`stock_loaded`, hidden field). Saving only adds the **difference** the admin typed: `stock = GREATEST(0, stock + ?)`. If the stock changed while the form was open, the admin gets a note. | ✅ Form open, customer buys 5, admin saves → stock stays **10**, message *"the stock changed while you were editing – it is now 10"*. New test: admin types 15 → 20 while a customer buys 5 → **15** (10 left + 5 new). |
| F2 | The summary page saves the total it shows (`$_SESSION['checkout_total']`). `order-place.php` compares it with the database total and stops if it is different. | ✅ Price raised while on the summary → first click: **no order**, message *"The total of your order has changed … Please check the new total and click "Place order" again."* The second click after seeing the new total → 49.80 €. |
| F3 | `admin/order-status.php` now runs in a transaction and locks the order row (`SELECT … FOR UPDATE`), the same lock the customer's cancel uses. | ✅ The admin's click waits for the running cancel, then gets *"This order was cancelled. The status can't be changed."* Status **cancelled**, stock back – no more "shipped + in stock". |
| F4 | `session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax'])` before `session_start()`. | ✅ Cookie is now `PHPSESSID=…; HttpOnly; SameSite=Lax` – browsers no longer send it with forms from other websites. (Full fix with tokens stays on the "next sprints" list.) |

All 32 tests that passed before still pass (buying at the same time, blocked accounts, fake input, security …).
**Still open (low):** F5 status can go backwards · F6 "Hello, Lena" on public pages after a block · F7 no limit on wrong passwords.

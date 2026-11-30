# 🌿 Git guide – Leaf & Pot

## The one big rule

**Never push to `main`.** `main` is our working version. You always work on your **own branch** and open a **pull request**. Then someone reviews it and merges it. GitHub blocks direct pushes to `main`, so if you see an error about `main`, you're just on the wrong branch.

---

## One-time setup

1. Install **Git** (git-scm.com, default settings) and **XAMPP**.
2. Accept the GitHub invite from the email.
3. Open VS Code → **Terminal → New Terminal** and tell Git who you are (use your GitHub email):
   ```
   git config --global user.name "Your Name"
   git config --global user.email "you@example.com"
   ```
4. Go to the XAMPP folder and download the project:
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/SariRamazan2026/leaf-and-pot.git
   code leaf-and-pot
   ```
   On a Mac, use `cd /Applications/XAMPP/htdocs`. If a browser window asks you to sign in to GitHub, click **Authorize**.

---

## Every new task (one Trello card = one branch)

### 1. Get the newest version of `main`
```
git checkout main
git pull
```

### 2. Create your branch
```
git checkout -b feature/shop-page
```
Name it `feature/` + what you build, in small letters with dashes and no spaces.

| Who | Example branches |
|---|---|
| Ramazan | `feature/register`, `feature/cart`, `feature/checkout` |
| Tanja | `feature/categories`, `feature/product-form`, `feature/admin-orders` |
| Mabinty | `feature/global-css`, `feature/shop-page`, `feature/my-orders` |

👉 VS Code shows your current branch in the **bottom left corner**. Check it before you start coding!

### 3. Work and save in small steps
```
git add .
git commit -m "Add product grid to shop page"
```
Commit every time something small works, and say in the message what you did.

### 4. Push your branch to GitHub
The first time:
```
git push -u origin feature/shop-page
```
After that, just:
```
git push
```

### 5. Open a pull request
1. Go to the repo on GitHub and click the yellow **Compare & pull request** button.
2. Write what you did and add the story ID (e.g. `US-S02`).
3. Add a reviewer (Ramazan, or a teammate for Ramazan's pull requests) and click **Create pull request**.
4. If changes are requested, fix them on the **same branch**, then commit and push again. The pull request updates by itself.

### 6. After it's merged, go back to `main`
```
git checkout main
git pull
```
Then start again at step 2 with a new branch for your next card.

---

## Good to know

**Main got new code while you're still working?** Bring it into your branch:
```
git checkout main
git pull
git checkout feature/shop-page
git merge main
```

- **Switching branches:** commit your work first, or Git won't let you switch.
- **Where am I?** `git status` shows your branch and what changed.
- **Shared files** (`components/navbar.php`, `header.php`, `css/style.css`, `components/db-connect.php`): tell the group before you change them.
- **A "conflict" or an error you don't understand?** Don't delete anything. Send a screenshot to the group and we'll fix it together.

## Cheat sheet

| I want to… | Command |
|---|---|
| see my branch and my changes | `git status` |
| list all branches | `git branch` |
| switch to a branch | `git checkout feature/name` |
| create a new branch | `git checkout -b feature/name` |
| save my work | `git add .` then `git commit -m "message"` |
| upload my branch | `git push` (first time: `git push -u origin feature/name`) |
| get the newest code | `git pull` |

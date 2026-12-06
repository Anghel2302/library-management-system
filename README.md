# 📚 Library Management System (PHP + MySQL) — Free Capstone / Thesis Reference

A complete, working **Library Management System** with a **Chapter 1–5 documentation template**, ERD, DFD, flowchart, and user manual.
Free to use as a **reference or starting point** for your capstone or thesis project.

![Dashboard](screenshots/02-dashboard.png)

## ⬇️ Download

Click the green **Code** button → **Download ZIP**, or get the ready-to-use package from the **[Releases](../../releases/latest)** page.

## ✨ Features

| Module | What it does |
|---|---|
| 🔐 Login | Two roles: **Admin** and **Librarian**. Passwords are hashed; inactive accounts are blocked. |
| 📊 Dashboard | Totals, borrowed and overdue counts, unpaid fines, recent transactions, books due soon |
| 📖 Books & Categories | Add, edit, delete, search, filter by category, track copies and availability |
| 👥 Members | Students, faculty and staff, with ID numbers, course/section and status |
| 📤 Borrow | Checks member status, book limit, overdue books and available copies |
| 📥 Return | Fine is computed automatically (days late × fine per day), with paid/unpaid tracking |
| 🕒 Transactions | Full history, filter by status/date, mark fines as paid |
| ⚠️ Overdue | Printable list with contact numbers and fines to date |
| 📈 Reports | Most borrowed books, active borrowers, borrowing by category, fines collected (printable) |
| ⚙️ Admin | User accounts, library name, loan period, fine per day, max books per member |

Security basics are built in: prepared statements (no SQL injection), output escaping (no XSS), CSRF tokens on every form, and role-based access.

## 🛠️ Installation (XAMPP)

1. Install **[XAMPP](https://www.apachefriends.org/)** and start **Apache** and **MySQL**.
2. Copy the `source-code/library` folder to `C:\xampp\htdocs\`.
3. Open **http://localhost/phpmyadmin** → **Import** → choose `database/library_db.sql` → **Import**.
4. Open **http://localhost/library**.

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Librarian | `librarian` | `librarian123` |

> Works offline: Bootstrap and icons are included, so no internet is needed during your defense.

## 📁 What's inside

```
source-code/library/     PHP source code (copy this to htdocs)
database/library_db.sql  Database with sample data
documentation/
  Chapter-1-to-5-Template.docx / .pdf   Editable thesis template with guide notes
  User-Manual.docx / .pdf               Step-by-step user manual
  diagrams/                             ERD, Context Diagram, DFD Level 1, System Flowchart
screenshots/             Screens of every main page
```

## 📝 About the documentation template

The template already contains the system-specific parts (objectives, scope, ERD, DFD, flowchart, data dictionary, tools, test cases). Parts that **must be your own** are marked with yellow **GUIDE** boxes:

- Background of the study → interview **your** target library
- Chapter 2 (Related Literature and Studies) → write from **real sources you actually read**
- Evaluation results → use **your own** survey data

## ⚠️ Please use this responsibly

This project is meant to help you **learn and build faster**, not to be submitted as-is. Your panel will ask you to explain the code and the database, so study how it works:

- Understand every module before your defense (start with `borrow.php` and `return.php`)
- Customize it for your target library and add your own features (barcode scanning, SMS reminders, online catalog…)
- Follow your school's rules on using reference code

## 🧰 Built with

PHP 8 · MySQL / MariaDB · Bootstrap 5 · Bootstrap Icons · Vanilla JavaScript

## 📜 License

MIT, free for personal and educational use. See [LICENSE](LICENSE).

---

⭐ If this helped you, give the repo a star and follow the channel for the next free thesis system!

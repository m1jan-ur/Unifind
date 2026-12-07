# UniFind – University Lost and Found Management System

Software Engineering (502098) team project · Department of Intelligence Computing

| Role | Name | Student ID |
| --- | --- | --- |
| Product Owner / Analyst | Noman Md Abdullah Al | 20244235 |
| ScrumMaster / Developer | Naim Ashraful Islam | 20244105 |
| Lead Architect / Developer | Taki Hossain Mohammed | 20244127 |
| QA Lead / Developer | Shanto Mijanur Rahman | 20244120 |

A web system where students and staff report lost items, register found items with photos,
search by category, date and location, and claim their belongings. The International Exchange Office
(admin) checks each claim before an item is handed over.

**Technologies:** HTML5 · CSS3 · PHP 8 (PDO) · MySQL 8 · Apache (XAMPP)

---

## 1. Run it on your computer (XAMPP, about 5 minutes)

1. Install **XAMPP** (https://www.apachefriends.org) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the whole `unifind` folder to `C:\xampp\htdocs\unifind`
   (macOS: `/Applications/XAMPP/htdocs/unifind`).
3. Open **http://localhost/phpmyadmin** → **Import** → choose `database/unifind.sql` → **Go**.
   This creates the `unifind` database with tables and sample data.
4. Open **http://localhost/unifind/** in the browser.

If your MySQL password is not empty, or you used another folder name, edit `config/config.php`
(`DB_PASS`, `BASE_URL`).

### Demo accounts

| Role | E-mail | Password |
| --- | --- | --- |
| Admin (International Exchange Office) | admin@deu.ac.kr | Admin@123 |
| Student (owner) | student@deu.ac.kr | Student@123 |
| Student (finder) | finder@deu.ac.kr | Student@123 |

New users can sign up, but only with an `@deu.ac.kr` e-mail (change `ALLOWED_EMAIL_DOMAIN` in `config/config.php`).

### Demo script for the presentation (3 minutes)

1. Log in as **finder@deu.ac.kr** → *Report found* → register a “Navy blue backpack”, Bags, Student Union,
   **Date found 29 Nov 2026** (matching needs dates within 7 days of the lost report of 27 Nov).
   The site says one owner with a matching lost report was notified.
2. Log out, log in as **student@deu.ac.kr** → the dashboard shows the match notification.
   Open *Search*, filter Electronics + Main Library → open “Black Samsung Galaxy phone” → **Claim this item** with a proof.
3. Try **http://localhost/unifind/admin/claims.php** as the student → *403 Forbidden*.
4. Log in as **admin@deu.ac.kr** → *Admin → Claims* → read the proof → **Approve**.
   Open the item → **Mark as collected by owner**.
5. Log back in as the student → the dashboard shows “Your claim … was approved”.

## 2. Run the automated tests

```
php tests/run_tests.php                       (macOS / Linux)
C:\xampp\php\php.exe tests\run_tests.php      (Windows)
```

21 tests check registration, login, SQL-injection safety, search, matching, archiving and the
claim rules. They use a temporary in-memory SQLite database, so your MySQL data is never touched.

## 3. Project structure (layered MVC)

```
unifind/
├── index.php            Home: newest found / lost items, quick search
├── register.php         Sign up with a university e-mail            (FR-01)
├── login.php, logout.php                                            (FR-02)
├── report.php           Report a lost item / register a found item  (FR-03, FR-04)
├── edit_item.php        Edit your own report                        (FR-03)
├── search.php           Search + filters + pagination               (FR-05)
├── item.php             Item details, claim form, matches           (FR-06, FR-07)
├── dashboard.php        My reports, my claims, notifications        (FR-10, US-08)
├── admin/               International Exchange Office pages         (FR-08, FR-09, FR-11)
│   ├── index.php        Overview numbers, pending claims, 90-day archive
│   ├── claims.php       Approve / reject claims
│   ├── items.php        Manage every item
│   ├── users.php        Block / unblock users
│   └── lists.php        Categories and campus locations
├── classes/             MODEL layer – one class per UML class, all SQL lives here
│   ├── Database.php     Singleton PDO connection
│   ├── User.php         UML User / Admin
│   ├── Item.php         UML Item / LostItem / FoundItem / Photo
│   ├── Claim.php        UML Claim (submit, approve, reject)
│   ├── Notification.php UML Notification
│   └── Lookup.php       UML Category / Location
├── includes/            header.php + footer.php (VIEW layout), functions.php (helpers), bootstrap.php
├── assets/css/style.css Responsive design (works on phones)
├── config/config.php    Database settings and business rules
├── database/unifind.sql MySQL schema + sample data
├── uploads/             Item photos (scripts are blocked here by .htaccess)
└── tests/               Automated tests
```

**How a request flows:** the browser calls a page such as `item.php` (controller part at the top of the file)
→ it calls a model class such as `Claim::submit()` → the class runs prepared SQL through `Database::get()`
→ the page prints the HTML (view part at the bottom of the file, with header/footer templates).

## 4. Requirement → code map

| Requirement | Where it is implemented |
| --- | --- |
| FR-01 university e-mail only | `User::validateRegistration()`, `User::isUniversityEmail()` |
| FR-02 login and roles | `User::attemptLogin()`, `require_login()`, `require_admin()` in `includes/functions.php` |
| FR-03 report / edit lost items | `report.php`, `edit_item.php`, `Item::create()`, `Item::update()` |
| FR-04 found items with ≤ 3 photos, ≤ 5 MB | `Item::savePhotos()` (checks count, size and real file type) |
| FR-05 search and filters | `search.php`, `Item::search()`, `Item::countSearch()` |
| FR-06 match suggestions | `Item::findMatches()` – same category and location within 7 days |
| FR-07 one claim per user per item | `Claim::cannotClaimReason()` + `UNIQUE (item_id, user_id)` in the database |
| FR-08 approving one claim rejects the others | `Claim::approve()` inside one database transaction |
| FR-09 Open → Claimed → Returned / Archived | `Item::setStatus()`, `Item::archiveOld()` |
| FR-10 notifications | `Notification::send()`, `Notification::notifyMatches()`, dashboard |
| FR-11 admin manages reports, lists, users | `admin/*.php`, `User::setBlocked()`, `Lookup::add()/delete()` |
| NFR-01 security | `password_hash()` (bcrypt), PDO prepared statements, CSRF token on every form, `e()` output escaping, `session_regenerate_id()` |
| NFR-02 privacy | Reporter and claimant contact details are shown only on admin pages |
| NFR-05 usability on mobile | `@media (max-width: 820px)` rules in `style.css` |

## 5. Database tables

`users` · `categories` · `locations` · `items` (type = lost / found) · `photos` · `claims` · `notifications`
— see `database/unifind.sql` for every column, key and foreign key.

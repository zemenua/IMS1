# Ministry of Justice — Inventory & Materials Management System (IMS)

A bilingual (**English / አማርኛ**) web-based Inventory and Materials Management System built with **PHP** and **MySQL (PDO)**. It enforces a two-step **Maker-Checker** workflow between **Recorder** and **Admin**.

## User Roles & Accounts

| Role | Username | Password | Permissions |
| :--- | :--- | :--- | :--- |
| **Recorder** (`recorder`) | `clerk1` | `123456` | Log new materials, edit/delete pending or rejected records, view directory & reports |
| **Admin** (`admin`) | `admin` | `123456` | View recorded materials only (no entry form), Approve or Reject pending records, print/export reports |

## Folder Structure
- `config.php` — Database connection (PDO) and session setup
- `database.sql` — MySQL schema and default user accounts
- `index.php` — Dashboard, recording form (Recorder), and approval directory (Admin)
- `lang.php` — English and Amharic translations
- `login.php` — Authentication page
- `logout.php` — Session logout
- `report.php` — Filterable official reports, print sign-off, and Excel (CSV) export
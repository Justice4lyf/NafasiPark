# NafasiPark 🅿️

Smart parking web app (PHP + MySQL) for XAMPP. *Demo college project — no real GPS, no real payments.*

## Setup (XAMPP)

1. Copy this `nafasi/` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Create the database — either:
   - Open `http://localhost/phpmyadmin` → **Import** → choose `database/nafasipark.sql`, **or**
   - Run: `C:\xampp\mysql\bin\mysql.exe -u root < database\nafasipark.sql`
4. Visit **http://localhost/nafasi/**

> If you installed in a different folder, change `BASE_URL` in `php/config.php`.
> If your MySQL `root` has a password, set `DB_PASS` in `php/config.php`.

## Demo accounts

| Role  | Email                   | Password   |
|-------|-------------------------|------------|
| Admin | admin@nafasipark.com    | `admin123` |
| User  | pascal@nafasipark.com   | `user123`  |

## Pricing logic

- Short stay (≤ 2 h): **1,000 TZS/hr** (hours rounded up, min 1 h)
- Long stay (> 4 h): discounted **700 TZS/hr**
- Daily cap: **10,000 TZS** per 24 h
- Premium cleaning: fixed **15,000 TZS**
- Payments are due within **14 days** (simulation only)

## Structure

```
index, stations, services, about, contact   public pages
login, register, logout                      auth
user_dashboard.php / admin_dashboard.php     dashboards (view switching via ?view=)
php/        config, functions, header, footer
css/        style.css (light) + darkmode.css (toggle in header)
js/         main.js (theme toggle, mobile nav)
database/   nafasipark.sql (schema + sample data)
assets/     images, icons, uploads/profile_pictures
```

Light/Dark mode toggle is the ☀/☾ button in the header — preference is saved in `localStorage`.

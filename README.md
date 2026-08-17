# Arena — Managementul concursurilor sportive

Proiect individual pentru cursul de aplicații web (FMI). Platformă PHP + MySQL prin care
organizatorii publică competiții sportive și probe, sportivii se înscriu online, iar
rezultatele devin clasamente publice, rapoarte PDF și exporturi Excel.

## Funcționalități

- **4 categorii de utilizatori** cu acțiuni specifice:
  - *Vizitator*: calendar competiții, clasamente, știri, formular de contact (cu captcha);
  - *Sportiv*: înscriere/retragere la probe, istoricul rezultatelor, diplomă PDF;
  - *Organizator*: CRUD competiții și probe, aprobarea înscrierilor (cu notificare email), introducerea rezultatelor, rapoarte și exporturi;
  - *Administrator*: gestiune utilizatori/roluri, sporturi, mesaje de contact, statistici de trafic.
- **Autentificare** cu `password_hash`, sesiuni HttpOnly/SameSite, logout complet (terminarea sesiunii).
- **Securitate**: prepared statements peste tot (SQL Injection), escapare la output (XSS), token CSRF pe toate formularele POST, validare server-side cu whitelisting (Form/Request Spoofing), captcha propriu pe formularele publice.
- **Rapoarte**: clasamente PDF (tFPDF, diacritice corecte), diplome PDF, export XLSX (writer propriu, fără librării grele) și CSV, import probe din CSV.
- **Integrare conținut extern parsat**: știri din RSS Gazeta Sporturilor și prognoza meteo Open-Meteo pentru locația competiției (server-side, cu cache, nu iframe).
- **Email**: PHPMailer prin SMTP; fără SMTP configurat, mesajele se înregistrează în `email_log` (mod dezvoltare).
- **Website analytics propriu**: vizite anonimizate pe zi/pagină, grafic fără librării externe.
- **SEO**: title/description per pagină, sitemap.xml, robots.txt, HTML semantic.

## Structură

```
public/           # document root (index.php = front controller, assets, .htaccess)
app/config/       # configurare + harta rutelor
app/lib/          # db (CRUD generic PDO), auth, security, form, view, models, mail, extern, pdf, xlsx, analytics
app/pages/        # cate un fisier per pagina (HTML cu <?php ?> imbricat)
app/views/        # layout comun (header/footer)
sql/schema.sql    # schema + date demo
docs/             # descrierea arhitecturii (Etapa 1)
```

## Rulare locală

```bash
# 1. Baza de date (MySQL/MariaDB)
mysql -u root --default-character-set=utf8mb4 < sql/schema.sql

# 2. Dependențe (PHPMailer, tFPDF)
composer install

# 3. Server de dezvoltare
php -S localhost:8000 -t public
```

Conturi demo (parola tuturor: `parola123`):
- admin: `admin@arena.ro`
- organizator: `maria@arena.ro`, `andrei@arena.ro`
- sportivi: `elena@sport.ro`, `mihai@sport.ro`, `ioana@sport.ro`, `vlad@sport.ro`

## Configurare producție

Se setează prin variabile de mediu sau `app/config/config.local.php` (neversionat):
`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, plus `SMTP_*` pentru trimiterea reală de email-uri.

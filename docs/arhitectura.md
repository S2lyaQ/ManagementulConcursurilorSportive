# Arhitectura aplicației (Etapa 1 — descriere)

## Roluri, entități și procese

**Roluri:** vizitator (public), sportiv, organizator, administrator. Fiecare pagină declară în
harta rutelor (`app/config/routes.php`) rolurile care o pot accesa; front controller-ul aplică
verificarea centralizat.

**Procese principale:**
1. Organizatorul creează o competiție (cu sport, locație, perioadă, termen de înscriere) și probele ei.
2. Sportivul se înscrie la o probă cât timp competiția este „deschisă” și capacitatea nu e atinsă.
3. Organizatorul aprobă/respinge înscrierile (sportivul e notificat pe email).
4. După desfășurare, organizatorul introduce rezultatele; ele devin clasamente publice,
   raport PDF și diplome pentru podium.

## Diagrama entități–relații

```mermaid
erDiagram
    USERS ||--o{ COMPETITII : organizeaza
    USERS ||--o{ INSCRIERI : face
    SPORTURI ||--o{ COMPETITII : clasifica
    COMPETITII ||--o{ PROBE : contine
    PROBE ||--o{ INSCRIERI : primeste
    INSCRIERI ||--o| REZULTATE : produce

    USERS { int id PK, varchar nume, varchar email UK, varchar parola_hash, enum rol, varchar club, date data_nasterii }
    SPORTURI { int id PK, varchar nume UK, text descriere }
    COMPETITII { int id PK, int sport_id FK, int organizator_id FK, varchar nume, varchar locatie, date data_start, date data_sfarsit, date deadline_inscriere, enum status }
    PROBE { int id PK, int competitie_id FK, varchar nume, varchar categorie, datetime data_ora, int capacitate_max }
    INSCRIERI { int id PK, int proba_id FK, int sportiv_id FK, enum status, timestamp data_inscriere }
    REZULTATE { int id PK, int inscriere_id FK-UK, int loc, decimal punctaj, varchar valoare }
```

Tabele auxiliare: `mesaje_contact` (formular public), `vizite` (analytics propriu, hash anonimizat),
`email_log` (jurnalul email-urilor trimise / mod dezvoltare).

## Fluxul unei cereri (use-case „înscriere la probă”)

```mermaid
sequenceDiagram
    participant S as Sportiv (browser)
    participant FC as Front controller (index.php)
    participant P as Pagina competitie.php
    participant DB as MySQL

    S->>FC: POST index.php?page=competitie&id=7 (action=inscriere, csrf_token, proba_id)
    FC->>FC: sesiune, rutare, log vizită
    FC->>P: include pagina
    P->>P: is_post_action(): metodă POST + verificare CSRF
    P->>DB: proba aparține competiției? deschisă? loc liber? dublură?
    DB-->>P: validări trecute
    P->>DB: INSERT inscrieri (prepared statement)
    P->>S: email de confirmare + redirect cu mesaj flash
```

## Componente

- **Front controller** (`public/index.php`) — punct unic de intrare; rutare pe whitelist,
  autorizare pe roluri, analytics.
- **Strat de date generic** (`app/lib/db.php`) — `db_select/insert/update/delete` peste PDO cu
  prepared statements; interogările cu JOIN stau exclusiv în `app/lib/models.php`.
- **Prezentare** — layout comun + partials; `render_table()` și `render_pagination()` generice;
  generator de formulare cu CSRF inclus și repopulare automată (persistența parametrilor).
- **Securitate** (`app/lib/security.php`) — escapare XSS (`e()`), CSRF, captcha propriu,
  poarta unică `is_post_action()` pentru toate acțiunile care modifică date.
- **Module** — email (`mail.php`), PDF (`pdf.php`), XLSX/CSV (`xlsx.php`),
  conținut extern parsat cu cache (`extern.php`), analytics (`analytics.php`).

## Decizii de proiectare

- PHP „vanilla”, fără framework: cerințele cursului cer mecanisme generice scrise de mână
  (CRUD, formulare, listare) — le implementăm o singură dată și le refolosim peste tot.
- Acțiunile care modifică starea se fac **doar prin POST + CSRF** (niciodată link GET).
- Ownership la nivel de model: `poate_administra_competitia()` — organizatorul editează doar
  competițiile proprii, indiferent ce ID-uri încearcă în URL/formulare.
- Sursele externe sunt descărcate server-side cu timeout și cache pe disc: aplicația rămâne
  funcțională și când sursa e picată (servește ultima versiune).

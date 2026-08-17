# Organizarea pe branch-uri și fluxul de lucru

## Principiu

Fiecare funcționalitate se dezvoltă pe branch-ul ei și se integrează în `main` printr-un merge
explicit (`--no-ff`), astfel încât graful istoricului arată clar ce s-a construit și în ce ordine.
Branch-urile se integrează **una câte una**, în ordinea în care au fost construite.

## Ordinea funcționalităților

| # | Branch | Conținut |
|---|---|---|
| 1 | `feature/schema-bd` | Schema MySQL (9 tabele) + date demo |
| 2 | `feature/crud-generic` | Stratul generic de acces la date: PDO + prepared statements |
| 3 | `feature/securitate` | Escapare XSS, token CSRF, captcha, poarta `is_post_action` |
| 4 | `feature/componente-ui` | Tabel și paginare generice, generator de formulare, mesaje flash |
| 5 | `feature/autentificare-sesiuni` | `password_hash`, sesiuni sigure, `require_role` |
| 6 | `feature/front-controller` | Rutare pe whitelist, layout comun, primele pagini |
| 7 | `feature/pagini-cont` | Înregistrare, login, logout, profil |
| 8 | `feature/competitii-public` | Listă cu filtre și paginare, detaliu competiție, înscriere |
| 9 | `feature/panou-sportiv` | Înscrierile mele, retragere de la probă |
| 10 | `feature/panou-organizator` | CRUD competiții și probe, aprobări, rezultate |
| 11 | `feature/panou-admin` | Utilizatori, roluri, sporturi |
| 12 | `feature/email-notificari` | PHPMailer, formular de contact, notificări |
| 13 | `feature/rapoarte-pdf` | Clasamente și diplome în PDF |
| 14 | `feature/export-import` | Export XLSX/CSV, import probe din CSV |
| 15 | `feature/surse-externe` | Știri RSS și prognoză meteo parsate server-side |
| 16 | `feature/analytics-seo` | Statistici proprii de trafic, sitemap, meta |
| 17 | `feature/redesign-ui` | Interfața: tipografie, apoi paleta galben-gri |
| 18 | `feature/documentatie` | Arhitectură, ghid CRUD, ghid PHP |
| 19 | `feature/documentatie-git` | Acest document |

Ordinea nu e întâmplătoare: întâi **infrastructura** (bază de date → acces la date → securitate →
componente → autentificare), apoi **rutarea**, apoi **funcționalitățile pe roluri**
(public → sportiv → organizator → admin), apoi **modulele de integrare**, la final
**interfața și documentația**.

Fiecare branch e funcțional în sine: codul trece de `php -l`, nu apelează funcții care încă nu
există, iar `routes.php` conține doar paginile deja implementate (3 rute la început, 25 la final).
Paginile neimplementate încă răspund cu 404 curat, pentru că front controller-ul verifică
existența fișierului înainte de a-l include.

## Integrarea unei funcționalități

```bash
git push origin feature/nume-functionalitate      # urcă branch-ul
git checkout main
git merge --no-ff feature/nume-functionalitate -m "Merge: descrierea functionalitatii"
git push origin main                              # urcă integrarea
```

`--no-ff` este esențial: fără el Git ar aplatiza istoricul, iar branch-ul ar dispărea din graf.

## Dezvoltarea unei funcționalități noi

```bash
git checkout main && git pull
git checkout -b feature/nume-functionalitate
# ... lucrezi; commit-uri mici, cu mesaje descriptive ...
git add -A && git commit -m "Ce face acest commit"
```
apoi se integrează cu pașii de mai sus.

## Comenzi utile la susținere

```bash
git log --oneline --graph --all       # graful complet
git branch -a                         # toate branch-urile
git show --stat feature/crud-generic  # ce a adus o anumită funcționalitate
```

## Ce urmează

| Branch | Conținut | Când |
|---|---|---|
| `feature/deploy-hosting` | configurare pentru hosting, instrucțiuni de deploy | după crearea contului de hosting |
| `feature/video-prezentare` | clipul demo pentru secțiunea multimedia | după înregistrarea clipului |
| `feature/smtp-real` | credențiale SMTP reale și testarea trimiterii | înainte de predare |
| `feature/recaptcha` *(opțional)* | reCAPTCHA în locul captcha-ului aritmetic | doar dacă se cere |

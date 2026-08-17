# CRUD în Arena — ghid pentru susținere

Condiția de promovare: funcționalitățile CRUD trebuie să existe **și să poți explica cum funcționează**.
Acest document e harta completă: unde e codul, cum funcționează, ce întrebări pot apărea.

## 1. Ideea centrală (spune asta întâi)

Aplicația nu are SQL împrăștiat prin pagini. Tot accesul la baza de date trece printr-un
**strat CRUD generic** în [`app/lib/db.php`](../app/lib/db.php), construit peste **PDO cu
prepared statements**:

| Operație | Funcție generică | Exemplu real din aplicație |
|---|---|---|
| **C**reate | `db_insert($tabel, $date)` | înscrierea la o probă: `db_insert('inscrieri', ['proba_id' => ..., 'sportiv_id' => ...])` în `app/pages/competitie.php` |
| **R**ead | `db_select()`, `db_select_one()`, `db_count()`, `db_query()` | lista sporturilor: `db_select('sporturi', [], ['order' => 'nume'])` |
| **U**pdate | `db_update($tabel, $date, $conditii)` | aprobarea unei înscrieri: `db_update('inscrieri', ['status' => 'aprobata'], ['id' => $iid])` în `app/pages/org_inscrieri.php` |
| **D**elete | `db_delete($tabel, $conditii)` | retragerea de la o probă: `db_delete('inscrieri', ['id' => $inscriereId])` în `app/pages/inscrierile_mele.php` |

De ce așa (argumentele care impresionează):
1. **Fără SQL Injection prin construcție** — valorile nu ajung niciodată concatenate în SQL,
   ci doar ca parametri legați (`:w0`, `:i1`...). Numele de tabele/coloane sunt validate cu
   regex în `db_ident()` (whitelisting de identificatori).
2. **Fără copy/paste** — o singură implementare pentru toate tabelele (cerință explicită din curs:
   „mecanism generic de inserare/modificare/obținere a informațiilor").
3. Interogările complexe (JOIN-uri, agregări) stau separat, în [`app/lib/models.php`](../app/lib/models.php) —
   tot cu parametri legați, apelate din pagini ca funcții cu nume de domeniu
   (`competitii_cauta()`, `clasament_proba()`, `inscrierile_sportivului()`).

## 2. Cum funcționează stratul generic (explică pe db.php)

- `db()` — conexiunea PDO unică (pattern singleton pe funcție statică); DSN cu `charset=utf8mb4`,
  `ERRMODE_EXCEPTION` (erorile devin excepții), `EMULATE_PREPARES = false` (prepared statements
  native în MySQL, nu simulate în PHP).
- `db_where($conditii, &$params)` — transformă un array asociativ în clauză WHERE:
  `['id' => 5]` → `WHERE `id` = :w0`; un array ca valoare devine `IN (...)`, `null` devine `IS NULL`.
- `db_select($tabel, $cond, $opt)` — SELECT cu opțiuni validate: `columns` (trecute prin `db_ident`),
  `order` (verificat cu regex ca să accepte doar `coloana ASC/DESC`), `limit`/`offset` (cast la int).
- `db_insert` construiește `INSERT INTO ... VALUES (:i0, :i1, ...)` și întoarce `lastInsertId()`.
- `db_update` construiește `SET col = :s0, ...` + WHERE; întoarce numărul de rânduri afectate.
- `db_delete` **refuză** apelul fără condiții (nu poți șterge tot tabelul din greșeală).

Detaliu bun de menționat: cu prepared statements native, un placeholder **nu poate fi refolosit**
(`:q` de două ori dă „Invalid parameter number") — de asta căutarea folosește `:q1` și `:q2`
în `competitii_cauta()`. E o diferență reală față de emulated prepares, descoperită la testare.

## 3. CRUD complet pe fiecare entitate (unde arăți fiecare operație)

| Entitate | Create | Read | Update | Delete |
|---|---|---|---|---|
| **users** | înregistrare (`register.php`) | listă + căutare admin (`admin_utilizatori.php`), login | profil + parolă (`profil.php`), rol de către admin | ștergere cont de către admin |
| **sporturi** | `admin_sporturi.php` | listă publică (filtre competiții) | `admin_sporturi.php` | `admin_sporturi.php` (blocat dacă are competiții) |
| **competitii** | `org_competitie_edit.php` | listă publică cu filtre+paginare (`competitii.php`), detaliu | același formular (create/edit unificat) | `org_competitii.php` (cascade pe probe/înscrieri) |
| **probe** | `org_probe.php` + **import CSV** (`import.php`) | detaliu competiție | `org_probe.php` | `org_probe.php` |
| **inscrieri** | butonul „Înscrie-te" (`competitie.php`) | „Înscrierile mele", panoul organizatorului | aprobare/respingere (`org_inscrieri.php`) | retragere sportiv (`inscrierile_mele.php`) |
| **rezultate** | formular organizator (`org_inscrieri.php`) | clasamente publice, PDF, export | același formular (insert-or-update) | cascade la ștergerea înscrierii |
| **mesaje_contact** | formular public (`contact.php`) | `admin_mesaje.php` | marcare „citit" | ștergere mesaj |
| **vizite** | logare automată la fiecare cerere (`analytics.php`) | dashboard statistici | — | — |

## 4. Fluxul unei operații de scriere (explică o dată, valabil peste tot)

Exemplu: aprobarea unei înscrieri (`app/pages/org_inscrieri.php`):

1. Cererea vine **POST** pe `index.php?page=org-inscrieri&proba_id=5`.
2. Front controller-ul (`public/index.php`) verifică ruta și **rolul** (`organizator`/`admin`).
3. Pagina apelează `is_post_action('schimba_status')` — verifică metoda HTTP, acțiunea
   și **tokenul CSRF** (`hash_equals` cu tokenul din sesiune).
4. **Ownership**: înscrierea e căutată doar în proba din URL, iar competiția probei trebuie
   să aparțină organizatorului curent (`poate_administra_competitia()`).
5. **Whitelisting**: statusul nou e acceptat doar din `['aprobata', 'respinsa']`.
6. Abia apoi: `db_update('inscrieri', ['status' => $nou], ['id' => $iid])` — prepared statement.
7. Efect secundar (email către sportiv) + `set_flash()` + **redirect** (pattern POST-Redirect-GET,
   ca refresh-ul să nu retrimită formularul).

## 5. Întrebări probabile la susținere (cu răspuns scurt)

- **„Ce e un prepared statement și de ce îl folosești?"** — Interogarea se trimite la MySQL cu
  placeholder-e, valorile pleacă separat; serverul nu mai interpretează valorile ca SQL, deci
  injecția devine imposibilă structural. În plus, planul de execuție se poate refolosi.
- **„Cum previi SQL Injection la numele de coloane?"** (nu pot fi parametri) — `db_ident()`
  validează cu `^[A-Za-z_][A-Za-z0-9_]*$` și pune backticks; `order` are propriul regex.
- **„De ce EMULATE_PREPARES = false?"** — vreau prepared statements reale în server, nu
  interpolate de driver; comportament strict + tipuri corecte.
- **„Unde e tranzacționalitatea/integritatea?"** — chei străine cu `ON DELETE CASCADE`
  (șterg competiția → cad probele și înscrierile), `UNIQUE(proba_id, sportiv_id)` împotriva
  înscrierilor duble, `UNIQUE(email)` la utilizatori. Verificările de business (capacitate,
  deadline) se fac în PHP înainte de insert.
- **„Cum faci paginarea?"** — `COUNT(*)` pentru total + `LIMIT/OFFSET` (cast int); parametrii
  de filtrare persistă în linkurile de paginare (`render_pagination()` copiază `$_GET`).
- **„Ce se întâmplă dacă două cereri inserează simultan?"** — constrângerea UNIQUE din BD e
  ultima linie de apărare; aplicația prinde excepția PDO (ERRMODE_EXCEPTION).

## 6. Demo de 2 minute (ordinea în care arăți)

1. Login organizator → creezi o competiție (INSERT) → apare în listă (SELECT).
2. Îi adaugi o probă, apoi o editezi (UPDATE) și ștergi una de test (DELETE).
3. Login sportiv → înscriere (INSERT cu verificări de capacitate/deadline/duplicat).
4. Înapoi organizator → aprobi (UPDATE + email) → introduci rezultat (INSERT/UPDATE).
5. Arăți clasamentul public + exportul (SELECT cu JOIN) și, la final, deschizi `db.php`
   și explici `db_where()` — 30 de secunde, e argumentul cel mai puternic.

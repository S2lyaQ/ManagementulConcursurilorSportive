# PHP pentru un developer Java — ghid de studiu pe proiectul Arena

Scris pentru cineva care știe Java (Spring, JDBC, servlets) și n-a scris PHP niciodată.
Fiecare secțiune leagă conceptul de codul real din proiect.

---

## 1. Diferența fundamentală: modelul de execuție

**Cea mai importantă idee din tot documentul.** În Java ai un proces JVM care pornește o dată,
ține obiecte în memorie (bean-uri Spring, connection pool, cache) și servește mii de cereri.

În PHP, **fiecare cerere HTTP rulează scriptul de la zero și moare la final**:

```
Cerere GET /index.php?page=home
  → PHP pornește, execută index.php linie cu linie
  → generează HTML, îl trimite
  → TOT se aruncă: variabile, conexiuni, obiecte. Nimic nu supraviețuiește.
Următoarea cerere → totul de la capăt.
```

Consecințe pe care le vezi în proiect:
- Nu există "aplicația pornește" — nu ai `main()`, nu ai container. `public/index.php` E aplicația,
  rulată integral la fiecare cerere.
- Starea între cereri trăiește doar în: **baza de date**, **sesiune** (`$_SESSION`, ținută de server
  pe disc, legată de un cookie) și cookie-uri. De-asta totul se salvează imediat în MySQL.
- Conexiunea PDO din `db()` se deschide per-cerere și moare cu cererea (în Java ai avea un pool).
  `static $pdo` din funcție înseamnă "o singură dată *pe durata acestei cereri*", nu global.

Analogie: e ca și cum fiecare request ar fi un `public static void main(String[] request)` complet nou.

## 2. Limbajul, în 10 minute, prin ochi de Java

### Variabile și tipuri — dinamice, cu `$`

```php
$nume = "Maria";      // String
$nume = 42;           // acum e int. Perfect legal. Nu există declarații de tip pe variabile.
```

Nu compilezi nimic; erorile de tip apar la rulare. PHP 8 permite type hints pe **parametrii și
return-ul funcțiilor** (le folosim peste tot: `function db_ident(string $name): string`), dar
variabilele locale rămân netipizate.

### `==` vs `===` — capcana clasică

`==` face conversii ("5" == 5 e true). **`===` compară și tipul**, ca `equals()` + instanceof.
Regula proiectului: totdeauna `===` / `!==`. La fel `in_array($x, $arr, true)` — al treilea
argument cere comparație strictă.

### Array-ul PHP = HashMap + ArrayList în același obiect

Structura de date universală. Cu chei numerice se poartă ca `List`, cu chei string ca `Map`,
și le poți amesteca:

```php
$user = ['nume' => 'Maria', 'rol' => 'organizator'];   // ~ Map<String,Object>
$roluri = ['sportiv', 'organizator', 'admin'];         // ~ List<String>
$user['club'] = 'Dinamo';                              // put()
foreach ($user as $cheie => $valoare) { ... }          // entrySet()
```

Tot proiectul curge pe array-uri: un rând din BD e un array asociativ (`$competitie['nume']`),
o listă de rânduri e array de array-uri. Nu avem DTO-uri/entități — în PHP procedural, array-ul
asociativ joacă rolul obiectului de date.

Atenție (diferit de Java!): array-urile se **copiază la atribuire** (value semantics), nu se
pasează prin referință. `$b = $a; $b['x'] = 1;` nu modifică `$a`. Referință doar explicit: `&$rand`
— folosit în `admin_sporturi.php` la `foreach ($sporturi as &$s)` ca să modifice elementele in-place.

### Funcții globale, nu clase

Java te obligă la clase; PHP nu. Proiectul e **procedural intenționat** (stilul cerut de curs):
`app/lib/*.php` sunt colecții de funcții globale — gândește-le ca metode statice dintr-un
`DbUtils`, `AuthUtils` etc., doar că fără prefixul clasei. Singura clasă din proiect e `ArenaPdf`
(extinde biblioteca tFPDF — moștenire clasică, `extends` există și aici).

```php
fn($r) => e($r['nume'])          // lambda; ~ r -> e(r.get("nume"))
function (...) use ($adminId) {} // closure; "use" capturează explicit variabila din exterior
                                 // (spre deosebire de Java, unde captura e implicită)
```

### Sintaxă de supraviețuire

```php
$x = $_GET['id'] ?? 0;        // null coalescing: dacă nu există, folosește 0 (~ Optional.orElse)
$s = "Salut, $nume";          // interpolare în stringuri cu ghilimele duble
$s = 'Salut, $nume';          // ghilimele simple = literal, fără interpolare
(int)$_GET['id']              // cast explicit — orice vine din HTTP e string!
$a . $b                       // concatenare cu punct, nu cu +
```

Ultimul punct e important la examen: **tot ce vine din `$_GET`/`$_POST` e string** (sau array
de stringuri). De-asta codul face peste tot `(int)($_GET['id'] ?? 0)`.

## 3. Web-ul în PHP: superglobals, sesiuni, include-uri

### Superglobals = request-ul, mereu la îndemână

În Spring primești `@RequestParam`, `HttpSession`, `HttpServletRequest` prin injecție.
În PHP există array-uri globale magice, disponibile oriunde:

| PHP | Echivalent Java |
|---|---|
| `$_GET['page']` | `request.getParameter(...)` (query string) |
| `$_POST['email']` | parametri din body-ul formularului |
| `$_SESSION['user_id']` | `session.getAttribute(...)` |
| `$_FILES['fisier']` | `MultipartFile` |
| `$_SERVER['REQUEST_METHOD']` | `request.getMethod()` |
| `$_COOKIE` | `request.getCookies()` |

Sesiunea funcționează identic conceptual cu Java: `session_start()` citește cookie-ul `PHPSESSID`
(≈ `JSESSIONID`), încarcă datele de pe disc în `$_SESSION`, iar la finalul cererii le scrie înapoi.
În proiect: `session_boot()` din `auth.php` pornește sesiunea cu cookie `HttpOnly` + `SameSite=Lax`.

### PHP e un motor de template-uri nativ

Un fișier `.php` e HTML în care "evadezi" în cod — exact ca JSP (`<% %>` / `<%= %>`):

```php
<?php foreach ($competitii as $c): ?>
    <h3><?= e($c['nume']) ?></h3>
<?php endforeach; ?>
```

- `<?= expr ?>` = `echo expr` = `<%= expr %>` din JSP.
- `foreach (...) : ... endforeach;` e sintaxa alternativă pentru blocuri, mai lizibilă în HTML.
- `e()` e funcția noastră de escapare (→ secțiunea securitate).

### `require` = compune fișiere, nu importă clase

`require 'db.php'` execută efectiv fișierul acolo, în acel punct — ca și cum ai fi copiat
conținutul (nu e `import`, care doar declară nume). Așa se asamblează aplicația:
`index.php` face require la config + toate lib-urile, apoi `include` pe pagina cerută.
Diferența require/include: `require` oprește totul dacă fișierul lipsește, `include` doar avertizează.

## 4. Arhitectura proiectului — hartă pentru un om de Spring

```
public/index.php        ≈ DispatcherServlet (front controller)
app/config/routes.php   ≈ @RequestMapping-urile, ca date (un array pagină → fișier/titlu/roluri)
app/pages/*.php         ≈ Controller + View la un loc (logica sus, HTML jos)
app/views/partials/     ≈ fragmente Thymeleaf (header/footer comune)
app/lib/db.php          ≈ un mini JdbcTemplate generic
app/lib/models.php      ≈ stratul Repository (interogările cu JOIN)
app/lib/auth.php        ≈ Spring Security foarte simplificat
app/lib/security.php    ≈ CSRF filter + escapare + captcha
app/lib/form.php        ≈ form tag library + Bean Validation (validator declarativ)
app/lib/view.php        ≈ helper-e de view (tabel generic, paginare, flash)
sql/schema.sql          ≈ schema.sql + data.sql
```

### Fluxul unei cereri (învață-l pe de rost — e răspunsul la "cum funcționează aplicația?")

`GET /index.php?page=competitie&id=2`:

1. **`public/index.php`** face `require` la config + lib-uri (definește toate funcțiile).
2. `session_boot()` — pornește sesiunea. `ob_start()` — pornește output buffering
   (HTML-ul se strânge într-un buffer, ca să putem trimite un header de redirect chiar și
   după ce s-a generat output; ≈ response buffering din servlets).
3. Se încarcă **`routes.php`** — array-ul rutelor. Cheia `competitie` → fișier `competitie.php`,
   rol `null` (publică). Pagină necunoscută → 404. **Whitelist**: nu se include niciodată un
   fișier construit din input.
4. Dacă ruta cere roluri → `require_role('organizator', 'admin')` — negăsit/nepotrivit =
   redirect cu mesaj (echivalentul unui security filter).
5. `log_visit()` — inserție în tabela `vizite` (analytics).
6. `render_page($route)` — include `header.php` (layout sus), apoi **fișierul paginii**,
   apoi `footer.php`.
7. În pagină: dacă e POST, se tratează acțiunea (vezi §6); altfel se citesc datele prin
   funcțiile din `models.php`/`db.php` și se randează HTML-ul.

### De ce nu MVC cu clase? (întrebare probabilă)

Răspuns onest pentru examen: cursul cere PHP procedural cu mecanisme generice scrise de mână
(CRUD generic, form generator, reutilizare HTML), nu un framework. Separarea există totuși:
paginile (controller+view) nu conțin SQL; datele vin din `db.php`/`models.php` (model);
layout-ul și componentele vizuale sunt în `views/` + `view.php` (prezentare).

## 5. Stratul de date: PDO = JDBC-ul PHP-ului

**PDO** (PHP Data Objects) e echivalentul aproape 1:1 al JDBC + `PreparedStatement`:

| PDO (proiect) | JDBC |
|---|---|
| `new PDO($dsn, $user, $pass, $opts)` | `DriverManager.getConnection(url, user, pass)` |
| `$pdo->prepare($sql)` | `conn.prepareStatement(sql)` |
| `$stmt->execute([':id' => 5])` | `ps.setInt(1, 5); ps.executeQuery()` |
| `$stmt->fetchAll()` | iterezi `ResultSet` → `List<Map<String,Object>>` |
| `PDO::ERRMODE_EXCEPTION` | SQLException (implicit în Java; în PHP trebuie cerut) |

Diferență plăcută: PDO are **parametri cu nume** (`:id`), nu doar poziționali (`?`).
Capcană de știut: cu `EMULATE_PREPARES = false` (prepared statements native, setat de noi),
**un placeholder nu poate apărea de două ori** în același SQL — de-asta căutarea are `:q1` și `:q2`.

### CRUD-ul generic din `db.php` — piesa centrală, explic-o linie cu linie

Gândește-l ca pe un mini-`JdbcTemplate` scris de tine. Exemplu, `db_insert`:

```php
function db_insert(string $table, array $data): int
{
    $cols = []; $keys = []; $params = []; $i = 0;
    foreach ($data as $col => $val) {
        $cols[] = db_ident($col);        // validează numele coloanei + backticks
        $k = ':i' . $i++;                // generează :i0, :i1, ...
        $keys[] = $k;
        $params[$k] = $val;              // valoarea pleacă SEPARAT, ca parametru
    }
    $sql = 'INSERT INTO ' . db_ident($table)
         . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $keys) . ')';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int)db()->lastInsertId();    // ≈ getGeneratedKeys()
}
```

Apel: `db_insert('inscrieri', ['proba_id' => 5, 'sportiv_id' => 4])`
→ `INSERT INTO `inscrieri` (`proba_id`, `sportiv_id`) VALUES (:i0, :i1)` + valori legate.

Două mecanisme de securitate, pe două niveluri:
1. **Valorile** — întotdeauna parametri legați (prepared statement) → SQL Injection imposibil
   structural.
2. **Identificatorii** (nume tabele/coloane — care NU pot fi parametri în SQL) — validați cu
   regex `^[A-Za-z_][A-Za-z0-9_]*$` în `db_ident()`. Orice altceva aruncă excepție.

`db_where()` transformă `['id' => 5, 'status' => ['a','b']]` în
`` WHERE `id` = :w0 AND `status` IN (:w1, :w2) `` — construit programatic, tot cu parametri.

`db_delete()` cu condiții goale **aruncă excepție** — protecție împotriva `DELETE FROM users` accidental.

Interogările cu JOIN nu încap într-un CRUD generic → stau ca SQL scris de mână în
`models.php`, dar tot cu parametri legați și apelate ca funcții de domeniu
(`clasament_proba($id)` ≈ metodă de Repository).

## 6. Ciclul unui formular — pattern-ul din TOATE paginile de scriere

Java te răsfață cu `@PostMapping` + `@Valid @ModelAttribute`. Aici totul e manual, dar
pattern-ul e fix același, repetat identic în fiecare pagină:

```php
if (is_post_action('salveaza')) {                  // 1. e POST? actiunea asta? CSRF valid?
    $errors = validate($_POST, [                    // 2. validare declarativă
        'nume'   => 'required|min:3|max:190',
        'status' => 'required|in:draft,deschisa,in_desfasurare,incheiata',
    ]);
    if (!$errors) {
        db_update('competitii', $date, ['id' => $id]);  // 3. scrierea, prin CRUD generic
        set_flash('success', 'Salvat.');                // 4. mesaj în sesiune
        redirect('org-competitii');                     // 5. Location: ... + exit
    }
}
// dacă erori → cad în HTML-ul de mai jos, care re-afișează formularul cu erorile + valorile vechi
```

De discutat la examen:
- **POST-Redirect-GET**: după orice scriere reușită → redirect. Refresh-ul nu mai retrimite
  formularul. `redirect()` golește buffer-ul, trimite header `Location` și face `exit`.
- **Mesaje flash**: `set_flash()` pune mesajul în `$_SESSION`; `get_flashes()` îl citește și îl
  ȘTERGE — supraviețuiește exact un redirect (≈ `RedirectAttributes.addFlashAttribute`).
- **Repopulare**: `old('nume')` citește valoarea din `$_POST` la re-afișare — utilizatorul nu
  pierde ce a scris ("persistența parametrilor" din cerințe).
- `validate()` e un mini Bean Validation: reguli ca stringuri (`required|min:3|in:a,b`),
  parsate și aplicate generic; `in:` = whitelisting (anti form spoofing).

## 7. Securitatea — cele 5 atacuri cerute și unde le tratăm

| Atac | Apărare | Cod |
|---|---|---|
| **SQL Injection** | prepared statements peste tot + `db_ident()` pe identificatori | `db.php` |
| **XSS** | `e()` = `htmlspecialchars(ENT_QUOTES, UTF-8)` la ORICE afișare de date | `security.php`; `<?= e(...) ?>` în toate paginile |
| **CSRF** | token aleator în sesiune (`random_bytes(32)`), hidden în orice form POST, verificat cu `hash_equals` | `csrf_token()`/`csrf_verify()`; poarta unică `is_post_action()` |
| **Form spoofing** (valori măsluite în HTML) | validare server-side + whitelisting (`in:`), verificare că FK-urile există, ownership | `validate()`, paginile org_* |
| **HTTP Request spoofing** (acțiuni prin URL-uri forjate) | scrierile DOAR pe POST + CSRF; GET nu modifică nimic; ownership pe ID-uri | `is_post_action()`, `poate_administra_competitia()` |

Plus: **captcha** aritmetic propriu pe formularele publice (contact, register) — răspunsul
corect stă în `$_SESSION`, nu în pagină; **sesiuni**: `session_regenerate_id(true)` la login
(anti session fixation — echivalentul `sessionFixation().migrateSession()` din Spring Security),
cookie `HttpOnly` (JS nu-l poate citi) + `SameSite=Lax` (nu pleacă pe cereri cross-site);
**parole**: `password_hash()` = BCrypt cu salt generat automat (≈ `BCryptPasswordEncoder`),
`password_verify()` la login. În BD stă doar hash-ul.

**Ownership** (autorizare pe obiect, nu doar pe rol): `poate_administra_competitia()` compară
`organizator_id` cu userul curent (adminul trece mereu). Chemată înainte de ORICE
editare/ștergere — degeaba schimbi ID-ul în URL, nu treci de ea.

## 8. Autentificare și roluri, pe scurt

- `attempt_login()`: caută userul după email, `password_verify()`, regenerează ID-ul de sesiune,
  pune `user_id` în `$_SESSION`. Atât — starea de "logat" = existența acestui id în sesiune.
- `current_user()`: dacă e `user_id` în sesiune, încarcă userul din BD (cache static per-cerere).
- `require_role('admin')`: nu e rolul potrivit → flash + redirect. Aplicat **centralizat** în
  front controller, pe baza rutelor — o pagină nouă e protejată doar declarând rolurile în array.
- Logout: golește `$_SESSION`, șterge cookie-ul, `session_destroy()` — "terminarea sesiunii"
  din cerințe. Butonul de logout e tot un form POST cu CSRF (un link GET ar permite logout forțat).

## 9. Module — două idei de reținut la fiecare

- **Email** (`mail.php`): cu SMTP configurat → PHPMailer; fără → mesajul se scrie în tabela
  `email_log` ("mod dezvoltare"). Pattern: degradare grațioasă, fluxul nu se rupe fără SMTP.
- **PDF** (`pdf.php`): clasa `ArenaPdf extends tFPDF` — singura moștenire din proiect; fontul
  DejaVu embedded ca diacriticele să iasă corect. Desenezi imperativ: `Cell(lățime, înălțime, text)`.
- **XLSX** (`xlsx.php`): un .xlsx e un ZIP cu XML-uri — le generăm de mână cu `ZipArchive`
  (4 fișiere: content types, rels, workbook, sheet). Fără librării grele. CSV: cu BOM UTF-8,
  altfel Excel strică diacriticele.
- **Extern** (`extern.php`): RSS (DigiSport, parsat cu SimpleXML) + meteo (Open-Meteo, JSON).
  Descărcate server-side cu timeout + **cache pe disc** (30 min); dacă sursa pică, servim
  ultima versiune din cache. Cerința spunea "conținut parsat, nu iframe".
- **Analytics** (`analytics.php`): insert per vizită; vizitatorul = hash din IP+UserAgent+ziua
  (anonimizat); statistici cu `COUNT(DISTINCT vizitator)` și `GROUP BY DATE(...)`.

## 10. Cheat-sheet Java ↔ PHP

| Java | PHP |
|---|---|
| `Map<String,Object>` / POJO | array asociativ `['k' => v]` |
| `List<T>` | array `[a, b, c]` |
| `str.equals(x)` | `$str === $x` |
| `Optional.orElse(d)` | `$x ?? $d` |
| `r -> f(r)` | `fn($r) => f($r)` |
| `String.format` / concat | interpolare `"text $var"` sau `.` |
| `import` | `require` (execută fișierul!) |
| `@RequestParam String id` | `$_GET['id']` (mereu string!) |
| `HttpSession` | `$_SESSION` (după `session_start()`) |
| `PreparedStatement` | `$pdo->prepare()` + `execute([...])` |
| `BCryptPasswordEncoder` | `password_hash()` / `password_verify()` |
| JSP / Thymeleaf | chiar fișierul PHP (`<?= ?>` în HTML) |
| `RedirectAttributes` flash | `set_flash()` / `get_flashes()` (peste `$_SESSION`) |
| `try (resource)` | nu e nevoie — totul moare la finalul cererii |

## 11. Capcane PHP de care să nu te împiedici la examen

1. `==` face conversii de tip; folosește `===`. (`"abc" == 0` era true în PHP vechi!)
2. `$_GET`/`$_POST` conțin **stringuri** — de-asta `(int)` peste tot.
3. Array-urile se copiază la atribuire (nu sunt referințe ca obiectele Java).
4. `isset($x)` = există și nu-i null; `empty($x)` = "falsy" (0, "", [], null). Nu-s totuna.
5. Variabilele NU supraviețuiesc între cereri — starea = BD + sesiune.
6. `header('Location: ...')` merge doar dacă nu s-a trimis deja output — de-asta `ob_start()`
   la începutul lui `index.php` și `exit` imediat după redirect.
7. `require` execută cod, nu doar "importă" — ordinea require-urilor contează.

## 12. Auto-verificare (răspunde cu voce tare, fără să te uiți)

1. Ce se întâmplă, pas cu pas, la `GET /index.php?page=competitii`?
2. De ce nu poate produce `db_insert()` SQL Injection? (două mecanisme, două niveluri)
3. Cum funcționează protecția CSRF? Unde se generează tokenul, unde se verifică, de ce `hash_equals`?
4. De ce după un POST reușit facem redirect în loc să randăm direct pagina?
5. Cum știe aplicația cine e logat, dacă nimic nu supraviețuiește între cereri?
6. Ce face `poate_administra_competitia()` și ce atac previne?
7. De ce parola se stochează cu `password_hash` și nu cu SHA-256 simplu?
   (răspuns: bcrypt e lent intenționat + salt automat per parolă → brute force și rainbow
   tables devin impracticabile; SHA-256 e rapid, deci atacabil offline)
8. Unde stă starea "userul a completat greșit formularul, re-afișează-i valorile"?

<h1>Despre Arena</h1>
<p><strong>Arena</strong> este o platformă de management al concursurilor sportive, dezvoltată ca proiect
    didactic la Facultatea de Matematică și Informatică: organizatorii publică competiții și probe,
    sportivii se înscriu online, iar rezultatele devin clasamente publice.</p>

<h2>Roluri în aplicație</h2>
<div class="grid">
    <div class="card"><h3>Vizitator</h3><p>Consultă calendarul competițiilor, clasamentele, știrile și poate trimite mesaje prin formularul de contact.</p></div>
    <div class="card"><h3>Sportiv</h3><p>Se înscrie la probele competițiilor deschise, își urmărește statusul înscrierilor și rezultatele, își descarcă diploma.</p></div>
    <div class="card"><h3>Organizator</h3><p>Creează competiții și probe, aprobă înscrierile, introduce rezultatele și generează rapoarte PDF/Excel.</p></div>
    <div class="card"><h3>Administrator</h3><p>Gestionează utilizatorii, sporturile și mesajele și urmărește statisticile de trafic ale platformei.</p></div>
</div>

<h2>Arhitectura pe scurt</h2>
<p>Aplicația este scrisă în <strong>PHP</strong> (fără framework) cu o bază de date <strong>MySQL</strong>,
    după un model MVC simplificat: un front controller unic rutează cererile către pagini, accesul la date
    trece printr-un strat CRUD generic cu prepared statements, iar interfața reutilizează un layout comun,
    un generator de formulare și componente de listare generice.</p>
<p>Securitate: protecție împotriva SQL Injection, XSS, CSRF, Form/Request Spoofing, captcha pe formularele
    publice, sesiuni cu cookie HttpOnly/SameSite și separarea strictă a rolurilor.</p>

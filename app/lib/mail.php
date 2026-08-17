<?php
// Trimiterea de email-uri. Cu SMTP configurat foloseste PHPMailer; fara
// (mediu de dezvoltare), mesajele sunt inregistrate in tabela email_log,
// astfel incat fluxurile aplicatiei raman testabile end-to-end.

function send_app_email(string $to, string $subject, string $htmlBody): bool
{
    if (SMTP_HOST === '') {
        db_insert('email_log', ['destinatar' => $to, 'subiect' => $subject, 'corp' => $htmlBody, 'trimis' => 0]);
        return true;
    }
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_FROM, APP_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->send();
        db_insert('email_log', ['destinatar' => $to, 'subiect' => $subject, 'corp' => $htmlBody, 'trimis' => 1]);
        return true;
    } catch (Throwable $e) {
        db_insert('email_log', ['destinatar' => $to, 'subiect' => '[EROARE] ' . $subject, 'corp' => $e->getMessage(), 'trimis' => 0]);
        return false;
    }
}

function trimite_email_inscriere(array $sportiv, array $proba, array $competitie): void
{
    send_app_email(
        $sportiv['email'],
        'Înscriere înregistrată — ' . $competitie['nume'],
        '<p>Salut, ' . e($sportiv['nume']) . '!</p>'
        . '<p>Înscrierea ta la proba <strong>' . e($proba['nume']) . '</strong> din cadrul competiției '
        . '<strong>' . e($competitie['nume']) . '</strong> (' . e(format_date($proba['data_ora'], true)) . ') a fost înregistrată '
        . 'și așteaptă aprobarea organizatorului.</p><p>Echipa Arena</p>'
    );
}

function trimite_email_status_inscriere(array $inscriere, string $status): void
{
    $aprobata = $status === 'aprobata';
    send_app_email(
        $inscriere['email'],
        ($aprobata ? 'Înscriere aprobată' : 'Înscriere respinsă') . ' — ' . $inscriere['competitie_nume'],
        '<p>Salut, ' . e($inscriere['sportiv']) . '!</p>'
        . '<p>Înscrierea ta la proba <strong>' . e($inscriere['proba_nume']) . '</strong> a fost '
        . ($aprobata ? '<strong>aprobată</strong>. Te așteptăm la start!' : '<strong>respinsă</strong> de organizator.')
        . '</p><p>Echipa Arena</p>'
    );
}

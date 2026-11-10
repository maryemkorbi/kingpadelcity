<?php
/**
 * King Padel City — form handler.
 * Receives the 4 website forms (newsletter, corporate, collaborations, contact)
 * and emails them to contact@kingpadelcity.com through the cPanel SMTP server.
 */

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require __DIR__ . '/mailer/PHPMailer/Exception.php';
require __DIR__ . '/mailer/PHPMailer/PHPMailer.php';
require __DIR__ . '/mailer/PHPMailer/SMTP.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function respond(bool $ok, string $message, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(false, 'Méthode non autorisée.', 405);
}

$config = require __DIR__ . '/mailer/config.php';

/* ---------- Form definitions ---------- */
$forms = [
    'newsletter' => [
        'subject' => 'Nouvelle inscription newsletter',
        'title'   => 'Inscription à la newsletter',
        'fields'  => ['email' => 'Email'],
        'required'=> ['email'],
    ],
    'corporate' => [
        'subject' => 'Demande Corporate',
        'title'   => 'Nouvelle demande Corporate / Team Building',
        'fields'  => [
            'name'         => 'Nom',
            'company'      => 'Entreprise',
            'email'        => 'Email professionnel',
            'phone'        => 'Téléphone',
            'participants' => 'Nombre de participants',
            'event_type'   => "Type d'événement",
            'message'      => 'Projet',
        ],
        'required'=> ['name', 'email'],
    ],
    'collaborations' => [
        'subject' => 'Proposition de collaboration',
        'title'   => 'Nouvelle proposition de collaboration',
        'fields'  => [
            'name'               => 'Prénom & Nom',
            'company'            => 'Marque / Entreprise',
            'email'              => 'Email',
            'phone'              => 'Téléphone',
            'collaboration_type' => 'Type de collaboration',
            'message'            => 'Proposition',
        ],
        'required'=> ['name', 'email'],
    ],
    'contact' => [
        'subject' => 'Message du site',
        'title'   => 'Nouveau message depuis la page Contact',
        'fields'  => [
            'name'    => 'Prénom & Nom',
            'email'   => 'Email',
            'phone'   => 'Téléphone',
            'topic'   => 'Objet',
            'message' => 'Message',
        ],
        'required'=> ['name', 'email', 'topic', 'message'],
    ],
];

$formId = (string)($_POST['form_id'] ?? '');
if (!isset($forms[$formId])) {
    respond(false, 'Formulaire inconnu.', 400);
}
$form = $forms[$formId];

/* ---------- Anti-spam ---------- */
// Honeypot: real visitors never see/fill this field.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    respond(true, 'Merci !'); // pretend success to bots
}

// Simple per-IP rate limit
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rlFile = sys_get_temp_dir() . '/kpc_rl_' . md5($ip);
$now = time();
$hits = [];
if (is_file($rlFile)) {
    $hits = array_filter(
        (array)json_decode((string)@file_get_contents($rlFile), true),
        fn($t) => is_int($t) && $t > $now - $config['rate_window']
    );
}
if (count($hits) >= $config['rate_limit']) {
    respond(false, 'Trop de demandes envoyées. Merci de réessayer dans quelques minutes.', 429);
}

/* ---------- Collect & validate ---------- */
$data = [];
foreach ($form['fields'] as $key => $label) {
    $val = trim((string)($_POST[$key] ?? ''));
    $val = str_replace("\0", '', $val);
    $max = $key === 'message' ? 5000 : 200;
    if (mb_strlen($val) > $max) {
        $val = mb_substr($val, 0, $max);
    }
    $data[$key] = $val;
}

foreach ($form['required'] as $key) {
    if ($data[$key] === '') {
        respond(false, 'Merci de remplir tous les champs obligatoires.', 422);
    }
}
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Adresse e-mail invalide.', 422);
}

/* ---------- Build email ---------- */
$e = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

$rowsHtml = '';
$rowsText = '';
foreach ($form['fields'] as $key => $label) {
    $val = $data[$key] !== '' ? $data[$key] : '—';
    $rowsHtml .= '<tr><td style="padding:10px 14px;background:#f6f3ea;font-weight:600;vertical-align:top;width:190px;border-bottom:1px solid #e7e1cf;">'
        . $e($label) . '</td><td style="padding:10px 14px;border-bottom:1px solid #e7e1cf;">'
        . nl2br($e($val)) . '</td></tr>';
    $rowsText .= $label . ' : ' . $val . "\n";
}

$page = $e((string)($_SERVER['HTTP_REFERER'] ?? ''));
$date = date('d/m/Y H:i');

$html = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#1a1a1a;max-width:640px;">'
    . '<h2 style="margin:0 0 16px;color:#1a1a1a;border-left:4px solid #c8a84b;padding-left:12px;">' . $e($form['title']) . '</h2>'
    . '<table cellspacing="0" cellpadding="0" style="border-collapse:collapse;width:100%;border:1px solid #e7e1cf;">' . $rowsHtml . '</table>'
    . '<p style="color:#888;font-size:12px;margin-top:16px;">Envoyé le ' . $date . ($page ? ' depuis ' . $page : '') . '<br>'
    . 'Répondez directement à cet e-mail pour écrire au client.</p></div>';

$text = $form['title'] . "\n\n" . $rowsText . "\nEnvoyé le " . $date . "\n";

$subject = '[Site] ' . $form['subject'];
if (!empty($data['name'])) {
    $subject .= ' — ' . $data['name'];
} elseif ($formId === 'newsletter') {
    $subject .= ' — ' . $data['email'];
}

/* ---------- Send ----------
 * Tries several delivery methods, in order, until one works:
 *   1. SMTP mail.kingpadelcity.com:465 (SSL)        — with your mailbox login
 *   2. SMTP localhost:587 / :25 (same server)       — works when the host blocks outgoing SMTP
 *   3. PHP mail() (the server's own sendmail)       — always available on cPanel
 */
$transports = [
    ['smtp', $config['smtp_host'], (int)$config['smtp_port'], (int)$config['smtp_port'] === 465 ? 'ssl' : 'tls', true],
    ['smtp', 'localhost', 587, '', true],
    ['smtp', 'localhost', 25,  '', false],
    ['mail'],
];
if (($config['smtp_pass'] ?? '') === '' || $config['smtp_pass'] === 'PUT_EMAIL_PASSWORD_HERE') {
    $transports = [['mail']]; // no password set: use the server's own mail system
}

$errors = [];
$sent = false;
foreach ($transports as $t) {
    $mail = new PHPMailer(true);
    try {
        if ($t[0] === 'smtp') {
            $mail->isSMTP();
            $mail->Host        = $t[1];
            $mail->Port        = $t[2];
            $mail->SMTPAuth    = $t[4];
            $mail->Username    = $config['smtp_user'];
            $mail->Password    = $config['smtp_pass'];
            $mail->SMTPSecure  = $t[3] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($t[3] === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
            $mail->SMTPAutoTLS = $t[1] !== 'localhost';
            $mail->Timeout     = 10;
            // cPanel mail certificates often don't match the hostname: don't let that block sending
            $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        } else {
            $mail->isMail();
            $mail->Sender = $config['from_email']; // envelope sender (-f)
        }
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($config['to_email']);
        $mail->addReplyTo($data['email'], $data['name'] ?? '');
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;
        $mail->send();
        $sent = true;
        break;
    } catch (\Throwable $ex) {
        $label = $t[0] === 'smtp' ? "smtp {$t[1]}:{$t[2]}" : 'mail()';
        $errors[] = $label . ' → ' . ($mail->ErrorInfo ?: $ex->getMessage());
    }
}

if ($errors) {
    error_log('[KPC send-mail] ' . implode(' | ', $errors));
}
if (!$sent) {
    $msg = "Une erreur est survenue lors de l'envoi. Merci de réessayer ou de nous écrire à " . $config['to_email'] . '.';
    if (!empty($config['debug'])) {
        $msg .= ' [DEBUG] ' . implode(' | ', $errors);
    }
    respond(false, $msg, 500);
}

$hits[] = $now;
@file_put_contents($rlFile, json_encode(array_values($hits)), LOCK_EX);

$okMessages = [
    'newsletter'     => 'Merci ! Votre inscription à la newsletter est confirmée.',
    'corporate'      => 'Merci ! Votre demande a bien été envoyée. Notre équipe vous recontacte très vite.',
    'collaborations' => 'Merci ! Votre proposition a bien été envoyée. Nous revenons vers vous rapidement.',
    'contact'        => 'Merci ! Votre message a bien été envoyé. Réponse sous 24h ouvrées.',
];
respond(true, $okMessages[$formId]);
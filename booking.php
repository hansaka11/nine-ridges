<?php
/**
 * Receives the request form.
 *  - fetch() from main.js gets JSON back; a normal form post is redirected to index.php.
 *  - Checks: CSRF token, hidden honeypot field, 10-second pause between requests,
 *    and every field on the server (the browser's checks are only a convenience).
 *  - Saves each request to storage/enquiries.php and optionally emails it.
 */
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

$wantsJson = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch')
    || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function finish(bool $json, int $status, array $payload, array $old = []): void
{
    if ($json) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        $_SESSION['flash'] = $payload + ['old' => $old];
        header('Location: index.php#reserve', true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.php#reserve', true, 303);
    exit;
}

/* ---- Is this a real visit to the page? ------------------------------------ */
$token = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
if (!hash_equals((string) $_SESSION['csrf'], $token)) {
    finish($wantsJson, 403, ['ok' => false, 'message' => 'This page has expired. Reload it and send your request again.']);
}
if (isset($_POST['website']) && trim((string) $_POST['website']) !== '') {
    // A bot filled the hidden field. Answer as if it worked, and save nothing.
    finish($wantsJson, 200, ['ok' => true, 'ref' => $cfg['ref_prefix'] . '-000000', 'email' => '']);
}
if (time() - (int) ($_SESSION['last_request'] ?? 0) < 10) {
    finish($wantsJson, 429, ['ok' => false, 'message' => 'Wait a few seconds before sending another request.']);
}

/* ---- Read the fields -------------------------------------------------------- */
$line = static function (string $key): string {
    $v = isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
    $v = preg_replace('/\s+/u', ' ', $v) ?? '';
    return trim($v);
};
$block = static function (string $key): string {
    $v = isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
    $v = str_replace("\r\n", "\n", $v);
    $v = preg_replace('/[^\P{C}\n\t]/u', '', $v) ?? '';
    return trim($v);
};
$len = static fn (string $s): int => function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);

$in = [
    'name'     => $line('name'),
    'email'    => $line('email'),
    'phone'    => $line('phone'),
    'checkin'  => $line('checkin'),
    'checkout' => $line('checkout'),
    'guests'   => $line('guests'),
    'room'     => $line('room') ?: 'any',
    'message'  => $block('message'),
];

/* ---- Check them ------------------------------------------------------------- */
$errors = [];

if ($len($in['name']) < 2 || $len($in['name']) > 80) {
    $errors['name'] = 'Enter your full name.';
}
if ($in['email'] === '' || $len($in['email']) > 120 || !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Enter an email address like name@example.com.';
}
if ($in['phone'] !== '' && !preg_match('/^[0-9+()\-. ]{6,24}$/', $in['phone'])) {
    $errors['phone'] = 'Use digits, spaces and + ( ) - only, or leave this empty.';
}

$parse = static function (string $s): ?DateTimeImmutable {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s ? $d : null;
};
$today = new DateTimeImmutable('today');
$in_d  = $parse($in['checkin']);
$out_d = $parse($in['checkout']);
$nights = 0;

if ($in_d === null) {
    $errors['checkin'] = 'Choose a check-in date.';
} elseif ($in_d < $today) {
    $errors['checkin'] = 'Choose a check-in date from today (' . $today->format('j M') . ') onward.';
}
if ($out_d === null) {
    $errors['checkout'] = 'Choose a check-out date.';
} elseif ($in_d !== null && $out_d <= $in_d) {
    $errors['checkout'] = 'Check-out must be after check-in.';
} elseif ($in_d !== null) {
    $nights = (int) $in_d->diff($out_d)->days;
    if ($nights > 30) {
        $errors['checkout'] = 'For stays longer than 30 nights, call or email us.';
    }
}

$guests = ctype_digit($in['guests']) ? (int) $in['guests'] : 0;
if ($guests < 1 || $guests > 10) {
    $errors['guests'] = 'Choose between 1 and 10 guests.';
}

$roomName = 'No preference';
if ($in['room'] !== 'any') {
    $found = null;
    foreach ($cfg['rooms'] as $r) {
        if ($r['id'] === $in['room']) {
            $found = $r;
            break;
        }
    }
    if ($found === null) {
        $errors['room'] = 'Choose a room from the list.';
    } else {
        $roomName = $found['name'];
        if ($guests > (int) $found['sleeps']) {
            $errors['guests'] = $found['name'] . ' sleeps up to ' . (int) $found['sleeps'] . '. Choose fewer guests or another room.';
        }
    }
}
if ($len($in['message']) > 1200) {
    $errors['message'] = 'Keep your message under 1,200 characters.';
}

if ($errors) {
    finish($wantsJson, 422, [
        'ok'      => false,
        'message' => 'Check the highlighted fields and send your request again.',
        'errors'  => $errors,
    ], $in);
}

/* ---- Save it, and optionally email it ------------------------------------------- */
$ref = $cfg['ref_prefix'] . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
$record = [
    'ref'      => $ref,
    'received' => date('c'),
    'name'     => $in['name'],
    'email'    => $in['email'],
    'phone'    => $in['phone'],
    'checkin'  => $in['checkin'],
    'checkout' => $in['checkout'],
    'nights'   => $nights,
    'guests'   => $guests,
    'room'     => $roomName,
    'message'  => $in['message'],
];

// The file starts with a line of PHP that stops execution, so even if a server
// were to serve it, the requests inside would never be shown.
$file = __DIR__ . '/storage/enquiries.php';
if (!is_dir(dirname($file))) {
    @mkdir(dirname($file), 0750, true);
}
if (!is_file($file)) {
    @file_put_contents($file, "<?php http_response_code(404); exit; ?>\n", LOCK_EX);
}
$saved = @file_put_contents(
    $file,
    json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . "\n",
    FILE_APPEND | LOCK_EX
) !== false;

$mailed = false;
if (!empty($cfg['mail']['enabled'])) {
    $body = "New stay request {$ref}\n\n"
          . "Name:   {$in['name']}\n"
          . "Email:  {$in['email']}\n"
          . 'Phone:  ' . ($in['phone'] ?: '-') . "\n"
          . "Dates:  {$in['checkin']} to {$in['checkout']} ({$nights} nights)\n"
          . "Guests: {$guests}\n"
          . "Room:   {$roomName}\n\n"
          . ($in['message'] !== '' ? "Message:\n{$in['message']}\n" : '');
    $headers = [
        'From: ' . $cfg['mail']['from'],
        'Reply-To: ' . $in['email'],          // already validated: no line breaks possible
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: PHP/' . PHP_VERSION,
    ];
    $subject = '=?UTF-8?B?' . base64_encode("Stay request {$ref}: {$in['name']}") . '?=';
    $mailed  = @mail($cfg['mail']['to'], $subject, $body, implode("\r\n", $headers));
}

if (!$saved && !$mailed) {
    finish($wantsJson, 500, [
        'ok'      => false,
        'message' => 'The request could not be saved. Call ' . $cfg['contact']['phone'] . ' or email ' . $cfg['contact']['email'] . '.',
    ], $in);
}

$_SESSION['last_request'] = time();
finish($wantsJson, 200, ['ok' => true, 'ref' => $ref, 'email' => $in['email'], 'nights' => $nights]);

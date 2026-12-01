<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

/* ------------------------------------------------------------------------
   Values for the forms: from a failed request (flash) or from the quick
   request bar in the hero (query string).
------------------------------------------------------------------------ */
$flash  = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$old    = is_array($flash['old'] ?? null) ? $flash['old'] : [];
$errors = is_array($flash['errors'] ?? null) ? $flash['errors'] : [];
$sentOk = !empty($flash['ok']);
$notice = (!$sentOk && is_string($flash['message'] ?? null)) ? $flash['message'] : '';
$sentEmail = is_string($flash['email'] ?? null) ? $flash['email'] : '';
$sentRef   = is_string($flash['ref'] ?? null) ? $flash['ref'] : '';

$val = static fn (string $k): string => isset($old[$k]) && is_string($old[$k]) ? $old[$k] : '';
$qs  = static fn (string $k): string => isset($_GET[$k]) && is_string($_GET[$k]) ? $_GET[$k] : '';
$isDate = static function (string $s): bool {
    return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
};
$pick     = static fn (string $k): string => $val($k) !== '' ? $val($k) : $qs($k);
$checkin  = $isDate($pick('checkin'))  ? $pick('checkin')  : '';
$checkout = $isDate($pick('checkout')) ? $pick('checkout') : '';
$guests   = max(1, min(10, (int) ($pick('guests') ?: 2)));
$roomSel  = $val('room') !== '' ? $val('room') : 'any';

function field_error(array $errors, string $name): string
{
    $msg = isset($errors[$name]) && is_string($errors[$name]) ? $errors[$name] : '';
    return '<p class="field__error" id="err-' . $name . '"' . ($msg === '' ? ' hidden' : '') . '>' . e($msg) . '</p>';
}
function aria_invalid(array $errors, string $name): string
{
    return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="err-' . $name . '"' : '';
}

/* ------------------------------------------------------------------------ */
$today     = date('Y-m-d');
$heroPhoto = photo('hero');
$rooms     = $cfg['rooms'];
$prices    = array_column($rooms, 'price');
$contact   = $cfg['contact'];
$siteUrl   = rtrim((string) $cfg['url'], '/');
$assetV    = (string) (@filemtime(__DIR__ . '/assets/css/style.css') ?: 1);

$ld = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Hotel',
    'name'        => $cfg['name'],
    'description' => $cfg['description'],
    'telephone'   => $contact['phone'],
    'email'       => $contact['email'],
    'priceRange'  => $cfg['currency'] . min($prices) . '–' . $cfg['currency'] . max($prices),
    'address'     => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => $contact['address'][0] ?? '',
        'addressLocality' => $contact['address'][1] ?? '',
    ],
];
if ($siteUrl !== '') {
    $ld['url'] = $siteUrl;
    if ($heroPhoto) {
        $ld['image'] = $siteUrl . '/' . $heroPhoto;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($cfg['title']) ?></title>
<meta name="description" content="<?= e($cfg['description']) ?>">
<meta name="theme-color" content="#0E2A25">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($cfg['title']) ?>">
<meta property="og:description" content="<?= e($cfg['description']) ?>">
<?php if ($siteUrl !== ''): ?>
<link rel="canonical" href="<?= e($siteUrl) ?>/">
<meta property="og:url" content="<?= e($siteUrl) ?>/">
<?php if ($heroPhoto): ?>
<meta property="og:image" content="<?= e($siteUrl . '/' . $heroPhoto) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<?php endif; ?>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/besley-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/hanken-grotesk-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/style.css?v=<?= e($assetV) ?>">
<script>document.documentElement.className += ' js';</script>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</head>
<body>
<a class="skip" href="#rooms">Skip to the rooms</a>

<header class="nav" data-nav>
  <div class="container nav__bar">
    <a class="nav__brand" href="#top"><?= e($cfg['name']) ?></a>
    <nav class="nav__menu" id="menu" aria-label="Main">
      <a href="#rooms">Rooms</a>
      <a href="#day">A day here</a>
      <a href="#reserve">Contact</a>
    </nav>
    <a class="btn btn--ember btn--sm nav__cta" href="#reserve"><span>Request<span class="nav__more"> a stay</span></span></a>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="menu">
      <span class="sr-only">Menu</span><i aria-hidden="true"></i>
    </button>
  </div>
</header>

<main id="main">

<!-- ============================================================ HERO -->
<section class="hero<?= $heroPhoto ? ' hero--photo' : '' ?>" id="top" aria-labelledby="hero-title" data-hero data-tz="<?= e($cfg['timezone']) ?>">
  <div class="hero__stage" data-stage>
<?php if ($heroPhoto): ?>
    <img class="hero__photo" src="<?= e($heroPhoto) ?>" alt="<?= e($cfg['hero']['photo_alt']) ?>" fetchpriority="high">
<?php else: ?>
    <?= scene(7, [
        'class'  => 'scene--hero',
        'stars'  => 90,
        'attrs'  => ' data-scene="live"',
        'ridges' => [['wide', 1440, 520, 1.0], ['narrow', 720, 520, 0.55]],
    ]) ?>
<?php endif; ?>
    <div class="hero__shade" aria-hidden="true"></div>

    <div class="container hero__body">
      <h1 class="hero__title" id="hero-title" data-title><?= e($cfg['hero']['headline']) ?></h1>

<?php if (!$heroPhoto): ?>
      <div class="dial" data-dial>
        <div class="dial__head">
          <p class="dial__time" aria-hidden="true">
            <span class="dial__clock" data-dial-clock>6:00</span><span class="dial__ampm" data-dial-ampm>pm</span><span class="dial__zone">hotel time</span>
          </p>
          <p class="dial__caption" data-dial-caption></p>
          <div class="dial__aside">
            <button class="dial__now" type="button" data-dial-now hidden>Back to now</button>
          </div>
        </div>
        <input class="dial__range" type="range" min="0" max="1435" step="5" value="1000" data-dial-range aria-label="Time of day at the hotel">
        <div class="dial__ticks" aria-hidden="true">
          <span style="--at:25%">6 am</span><span style="--at:50%">Noon</span><span style="--at:75%">6 pm</span>
        </div>
      </div>
<?php endif; ?>
    </div>
  </div>

  <div class="hero__deck">
    <div class="container deck">
      <p class="deck__lead"><?= e($cfg['hero']['lead']) ?><?php if (!$heroPhoto && ($cfg['hero']['lead_dial'] ?? '') !== ''): ?> <span class="needs-js"><?= e($cfg['hero']['lead_dial']) ?></span><?php endif; ?></p>
      <form class="quick" action="#reserve" method="get" data-quick>
        <div class="qf">
          <label for="q-checkin">Check-in</label>
          <input id="q-checkin" type="date" name="checkin" min="<?= e($today) ?>" value="<?= e($checkin) ?>" required>
        </div>
        <div class="qf">
          <label for="q-checkout">Check-out</label>
          <input id="q-checkout" type="date" name="checkout" min="<?= e($today) ?>" value="<?= e($checkout) ?>" required>
        </div>
        <div class="qf qf--guests">
          <label for="q-guests">Guests</label>
          <select id="q-guests" name="guests">
<?php for ($g = 1; $g <= 10; $g++): ?>
            <option value="<?= $g ?>"<?= $g === $guests ? ' selected' : '' ?>><?= $g ?></option>
<?php endfor; ?>
          </select>
        </div>
        <button class="btn btn--ember" type="submit">Request these dates</button>
      </form>
    </div>
  </div>
</section>

<!-- ============================================================ ROOMS -->
<section class="section" id="rooms" aria-labelledby="rooms-title">
  <div class="container">
    <header class="section__head">
      <h2 class="section__title" id="rooms-title">Rooms</h2>
      <p class="section__intro">Every room looks out over the ridges. They differ in when the light arrives.</p>
    </header>

    <ul class="rooms">
<?php foreach ($rooms as $r):
    $img = photo($r['id']);
    [$vt, $vp] = clock12($r['view_time']);
    $seed = abs(crc32($r['id'])) % 900 + 11;
?>
      <li class="room">
        <div class="room__view">
<?php if ($img): ?>
          <img src="<?= e($img) ?>" alt="<?= e($r['name'] . '. ' . $r['facing']) ?>" loading="lazy">
<?php else: ?>
          <?= scene($seed, [
              'class'  => 'scene--view',
              'stars'  => 40,
              'attrs'  => ' data-scene="static" data-time="' . e($r['view_time']) . '"',
              'ridges' => [['view', 640, 400, 0.6]],
          ]) ?>
          <span class="room__caption">The view at <?= $vt ?>&nbsp;<?= $vp ?></span>
<?php endif; ?>
        </div>

        <div class="room__main">
          <h3 class="room__name"><?= e($r['name']) ?></h3>
          <p class="room__facing"><?= e($r['facing']) ?></p>
          <p class="room__summary"><?= e($r['summary']) ?></p>
          <dl class="specs">
            <div><dt>Size</dt><dd><?= e(nb($r['size'])) ?></dd></div>
            <div><dt>Bed</dt><dd><?= e($r['bed']) ?></dd></div>
            <div><dt>Sleeps</dt><dd><?= (int) $r['sleeps'] ?></dd></div>
          </dl>
        </div>

        <div class="room__book">
          <p class="room__price"><span class="room__amount"><?= e($cfg['currency'] . number_format((int) $r['price'])) ?></span> <span class="room__per">per night</span></p>
          <a class="btn btn--line" href="#reserve" data-room="<?= e($r['id']) ?>">Request this room</a>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
  </div>
</section>

<!-- ============================================================ A DAY HERE -->
<section class="section section--paper" id="day" aria-labelledby="day-title">
  <div class="container day">
    <header class="day__head">
      <h2 class="section__title" id="day-title">A day here</h2>
      <p class="section__intro">Nothing is scheduled for you. This is what happens at the hotel, in the order it happens.</p>
    </header>

    <ol class="moments">
<?php foreach ($cfg['day'] as $m): [$ct, $cp] = clock12($m['time']); $extra = $m['tag'] !== 'Included'; ?>
      <li class="moment" data-minutes="<?= minutes_of($m['time']) ?>">
        <span class="moment__dot" aria-hidden="true"></span>
        <time class="moment__time" datetime="<?= e($m['time']) ?>"><?= $ct ?><span><?= $cp ?></span></time>
        <div class="moment__body">
          <h3><?= e($m['title']) ?></h3>
          <p><?= e($m['text']) ?></p>
        </div>
        <span class="tag<?= $extra ? ' tag--extra' : '' ?>"><?= e($m['tag']) ?></span>
      </li>
<?php endforeach; ?>
    </ol>
  </div>
</section>

<!-- ============================================================ REQUEST -->
<section class="reserve" id="reserve" aria-labelledby="reserve-title">
  <svg class="reserve__ridge" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <path d="<?= ridge_path(89, 1440, 140, 0.62, 0.34, 1.7) ?>"/>
  </svg>

  <div class="container reserve__grid">
    <div class="reserve__intro">
      <h2 class="section__title" id="reserve-title">Ask for your dates</h2>
      <p class="reserve__text">This sends a request, not a booking. We check availability and reply by email <?= e($contact['reply']) ?>.</p>

      <dl class="contact">
        <div class="contact__row"><dt>Address</dt><dd><?= implode('<br>', array_map('e', $contact['address'])) ?></dd></div>
        <div class="contact__row"><dt>Phone</dt><dd><a href="tel:<?= e(preg_replace('/[^+\d]/', '', $contact['phone'])) ?>"><?= e($contact['phone']) ?></a></dd></div>
        <div class="contact__row"><dt>Email</dt><dd><a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a></dd></div>
        <div class="contact__row"><dt>Arrival</dt><dd>Check-in from <?= e($contact['checkin']) ?><br>Check-out by <?= e($contact['checkout']) ?></dd></div>
      </dl>
    </div>

    <div class="reserve__panel">
      <form id="booking-form" class="form" action="booking.php" method="post" novalidate data-booking<?= $sentOk ? ' hidden' : '' ?>>
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <p class="hp" aria-hidden="true"><label>Leave this field empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>

        <p class="notice form__wide" role="alert" data-status tabindex="-1"<?= $notice === '' ? ' hidden' : '' ?>><?= e($notice) ?></p>

        <div class="field">
          <label for="f-name">Full name</label>
          <input id="f-name" name="name" type="text" autocomplete="name" maxlength="80" value="<?= e($val('name')) ?>"<?= aria_invalid($errors, 'name') ?>>
          <?= field_error($errors, 'name') ?>
        </div>
        <div class="field">
          <label for="f-email">Email</label>
          <input id="f-email" name="email" type="email" autocomplete="email" maxlength="120" value="<?= e($val('email')) ?>"<?= aria_invalid($errors, 'email') ?>>
          <?= field_error($errors, 'email') ?>
        </div>
        <div class="field">
          <label for="f-checkin">Check-in</label>
          <input id="f-checkin" name="checkin" type="date" min="<?= e($today) ?>" value="<?= e($checkin) ?>"<?= aria_invalid($errors, 'checkin') ?>>
          <?= field_error($errors, 'checkin') ?>
        </div>
        <div class="field">
          <label for="f-checkout">Check-out</label>
          <input id="f-checkout" name="checkout" type="date" min="<?= e($today) ?>" value="<?= e($checkout) ?>"<?= aria_invalid($errors, 'checkout') ?>>
          <?= field_error($errors, 'checkout') ?>
        </div>
        <div class="field">
          <label for="f-guests">Guests</label>
          <select id="f-guests" name="guests"<?= aria_invalid($errors, 'guests') ?>>
<?php for ($g = 1; $g <= 10; $g++): ?>
            <option value="<?= $g ?>"<?= $g === $guests ? ' selected' : '' ?>><?= $g ?></option>
<?php endfor; ?>
          </select>
          <?= field_error($errors, 'guests') ?>
        </div>
        <div class="field">
          <label for="f-room">Room</label>
          <select id="f-room" name="room"<?= aria_invalid($errors, 'room') ?>>
            <option value="any"<?= $roomSel === 'any' ? ' selected' : '' ?>>No preference</option>
<?php foreach ($rooms as $r): ?>
            <option value="<?= e($r['id']) ?>"<?= $roomSel === $r['id'] ? ' selected' : '' ?>><?= e($r['name']) ?></option>
<?php endforeach; ?>
          </select>
          <?= field_error($errors, 'room') ?>
        </div>
        <div class="field form__wide">
          <label for="f-phone">Phone <span class="field__opt">(optional)</span></label>
          <input id="f-phone" name="phone" type="tel" autocomplete="tel" maxlength="24" value="<?= e($val('phone')) ?>"<?= aria_invalid($errors, 'phone') ?>>
          <?= field_error($errors, 'phone') ?>
        </div>
        <div class="field form__wide">
          <label for="f-message">Anything we should know? <span class="field__opt">(optional)</span></label>
          <textarea id="f-message" name="message" rows="3" maxlength="1200"<?= aria_invalid($errors, 'message') ?>><?= e($val('message')) ?></textarea>
          <?= field_error($errors, 'message') ?>
        </div>

        <div class="form__wide form__foot">
          <button class="btn btn--ember" type="submit" data-submit>Send request</button>
          <p class="form__note">We use your details only to reply to this request.</p>
        </div>
      </form>

      <div class="sent" data-sent tabindex="-1"<?= $sentOk ? '' : ' hidden' ?>>
        <svg class="sent__tick" viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24"/><path d="M15 27l7.5 7.5L37 19"/></svg>
        <h3 class="sent__title">Request sent</h3>
        <p>We'll email <strong data-sent-email><?= e($sentEmail) ?></strong> <?= e($contact['reply']) ?> to confirm dates and price.</p>
        <p>Your reference is <strong data-sent-ref><?= e($sentRef) ?></strong>.</p>
        <a class="btn btn--line-light" href="index.php#reserve" data-sent-reset>Send another request</a>
      </div>
    </div>
  </div>
</section>

</main>

<footer class="footer">
  <div class="container footer__bar">
    <p class="footer__brand"><?= e($cfg['name']) ?></p>
    <p><?= implode(', ', array_map('e', $contact['address'])) ?></p>
    <p>&copy; <?= date('Y') ?> <?= e($cfg['name']) ?>. All rights reserved.</p>
  </div>
</footer>

<script src="assets/js/main.js?v=<?= e((string) (@filemtime(__DIR__ . '/assets/js/main.js') ?: 1)) ?>" defer></script>
</body>
</html>

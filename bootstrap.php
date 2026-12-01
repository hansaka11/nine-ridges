<?php
/**
 * Shared setup for index.php and booking.php.
 * You normally do not need to edit this file.
 */
declare(strict_types=1);

$cfg = require __DIR__ . '/config.php';
date_default_timezone_set($cfg['timezone']);

// Behind a proxy or CDN the connection to PHP may be plain HTTP even when the visitor uses HTTPS.
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    session_start();
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* ---------------------------------------------------------------- helpers */

/** Escape text for safe output in HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Keep "32 m²" together on one line. */
function nb(string $s): string
{
    return str_replace(' ', "\u{00A0}", $s);
}

/**
 * Returns the path of an optional photo from assets/img (hero, east-room, ...)
 * or null when there is none. Supported: avif, webp, jpg, jpeg, png.
 */
function photo(string $name): ?string
{
    foreach (['avif', 'webp', 'jpg', 'jpeg', 'png'] as $ext) {
        $rel = "assets/img/{$name}.{$ext}";
        if (is_file(__DIR__ . '/' . $rel)) {
            return $rel;
        }
    }
    return null;
}

/** "18:30" -> ['6:30', 'pm'] */
function clock12(string $hhmm): array
{
    [$h, $m] = array_map('intval', explode(':', $hhmm));
    return [sprintf('%d:%02d', $h % 12 === 0 ? 12 : $h % 12, $m), $h < 12 ? 'am' : 'pm'];
}

/** "18:30" -> 1110 (minutes since midnight) */
function minutes_of(string $hhmm): int
{
    [$h, $m] = array_map('intval', explode(':', $hhmm));
    return $h * 60 + $m;
}

/* ------------------------------------------------- the landscape generator
   The ridges are drawn from a seed, so every view gets its own silhouettes
   and they are the same on every visit. Colours come from CSS, not from here. */

const RIDGE_LAYERS = [
    // [baseline, swell height, waves across, colour mix %, parallax depth]
    [0.30, 0.15, 1.10,  14, 0.15],
    [0.42, 0.13, 1.50,  28, 0.30],
    [0.54, 0.12, 1.90,  42, 0.50],
    [0.66, 0.10, 2.40,  58, 0.70],
    [0.78, 0.09, 2.90,  78, 0.90],
    [0.90, 0.07, 3.50, 100, 1.20],
];

/** One smooth ridge line as an SVG path, closed along the bottom edge. */
function ridge_path(int $seed, int $w, int $h, float $base, float $swell, float $waves): string
{
    mt_srand($seed);
    $phase  = [mt_rand(0, 628) / 100, mt_rand(0, 628) / 100, mt_rand(0, 628) / 100];
    $margin = 40;   // the line runs past both edges so the parallax shift never shows a gap
    $steps  = 24;
    $pts    = [];
    for ($i = 0; $i <= $steps; $i++) {
        $x = -$margin + ($w + 2 * $margin) * $i / $steps;
        $t = $i / $steps * M_PI * 2 * $waves;
        $f = 0.58 * sin($t + $phase[0]) + 0.30 * sin($t * 2.3 + $phase[1]) + 0.12 * sin($t * 5.1 + $phase[2]);
        $pts[] = [$x, $h * $base - $h * $swell * $f];
    }
    $d = sprintf('M%.1f %.1f', $pts[0][0], $pts[0][1]);
    for ($i = 0; $i < $steps; $i++) {   // Catmull-Rom curve through the points
        $p0 = $pts[max($i - 1, 0)];
        $p1 = $pts[$i];
        $p2 = $pts[$i + 1];
        $p3 = $pts[min($i + 2, $steps)];
        $d .= sprintf(
            ' C%.1f %.1f %.1f %.1f %.1f %.1f',
            $p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6,
            $p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6,
            $p2[0], $p2[1]
        );
    }
    return $d . sprintf(' V%d H%.1f Z', $h + 2, $pts[0][0]);
}

/**
 * A sky with sun, moon, stars and layered ridges.
 * main.js sets the colours and the positions of sun and moon for a given time.
 *
 * $o['ridges'] is a list of [variant, viewBox width, viewBox height, waves scale].
 */
function scene(int $seed, array $o = []): string
{
    $stars  = $o['stars'] ?? 60;
    $class  = $o['class'] ?? '';
    $attrs  = $o['attrs'] ?? '';
    $ridges = $o['ridges'] ?? [['wide', 1440, 520, 1.0]];

    $out  = '<div class="scene ' . e($class) . '" aria-hidden="true"' . $attrs . '>';
    $out .= '<div class="scene__sky"></div><div class="scene__glow"></div>';

    mt_srand($seed * 7 + 1);
    $out .= '<svg class="scene__stars" viewBox="0 0 1000 600" preserveAspectRatio="xMidYMin slice" focusable="false">';
    for ($i = 0; $i < $stars; $i++) {
        $out .= sprintf(
            '<circle cx="%d" cy="%d" r="%.2f" opacity="%.2f"/>',
            mt_rand(0, 1000),
            (int) (pow(mt_rand(0, 1000) / 1000, 1.6) * 520),
            mt_rand(40, 150) / 100,
            mt_rand(30, 100) / 100
        );
    }
    $out .= '</svg><span class="scene__moon"></span><span class="scene__sun"></span>';

    foreach ($ridges as [$variant, $w, $h, $scale]) {
        $out .= '<svg class="scene__ridges scene__ridges--' . $variant . '" viewBox="0 0 ' . $w . ' ' . $h
              . '" preserveAspectRatio="none" focusable="false">';
        foreach (RIDGE_LAYERS as $i => [$base, $swell, $waves, $mix, $depth]) {
            $out .= '<path style="--m:' . $mix . '%;--k:' . $depth . '" d="'
                  . ridge_path($seed * 31 + $i * 17 + $w, $w, $h, $base, $swell, $waves * $scale) . '"/>';
        }
        $out .= '</svg>';
    }
    return $out . '</div>';
}

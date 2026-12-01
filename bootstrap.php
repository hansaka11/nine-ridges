<?php
/**
 * Shared setup for index.php and booking.php.
 * You normally do not need to edit this file.
 */
declare(strict_types=1);

$cfg = require __DIR__ . '/config.php';
date_default_timezone_set($cfg['timezone']);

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

/** Keep "28 m²" together on one line. */
function nb(string $s): string
{
    return str_replace(' ', "\u{00A0}", $s);
}

/**
 * Returns the path of an optional photo from assets/img (hero, ac-room, non-ac-room)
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

/* ------------------------------------------------- the lakeside generator
   Top two layers form soft distant treeline silhouettes across the lake;
   lower four layers form calm, layered lake water and gentle ripples. */

const LAKE_LAYERS = [
    // [baseline, swell height, waves across, colour mix %, parallax depth]
    [0.44, 0.045, 1.20,  18, 0.12],  // distant shore treeline
    [0.50, 0.032, 1.70,  32, 0.22],  // far lake bank
    [0.55, 0.008, 3.20,  46, 0.35],  // calm waterline horizon
    [0.66, 0.011, 4.40,  62, 0.55],  // mid-lake water ripple
    [0.78, 0.014, 5.60,  80, 0.80],  // near-shore ripple
    [0.90, 0.016, 6.80, 100, 1.05],  // foreground lake water
];

/** One smooth horizon or water ripple SVG path, closed along the bottom edge. */
function ridge_path(int $seed, int $w, int $h, float $base, float $swell, float $waves): string
{
    mt_srand($seed);
    $phase  = [mt_rand(0, 628) / 100, mt_rand(0, 628) / 100, mt_rand(0, 628) / 100];
    $margin = 40;
    $steps  = 28;
    $pts    = [];
    for ($i = 0; $i <= $steps; $i++) {
        $x = -$margin + ($w + 2 * $margin) * $i / $steps;
        $t = $i / $steps * M_PI * 2 * $waves;
        $f = 0.58 * sin($t + $phase[0]) + 0.30 * sin($t * 2.3 + $phase[1]) + 0.12 * sin($t * 5.1 + $phase[2]);
        $pts[] = [$x, $h * $base - $h * $swell * $f];
    }
    $d = sprintf('M%.1f %.1f', $pts[0][0], $pts[0][1]);
    for ($i = 0; $i < $steps; $i++) {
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
 * A sky with sun, moon, stars, distant shore and shimmering lake water.
 * main.js sets the colours and positions for any minute of the day.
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
        foreach (LAKE_LAYERS as $i => [$base, $swell, $waves, $mix, $depth]) {
            $out .= '<path style="--m:' . $mix . '%;--k:' . $depth . '" d="'
                  . ridge_path($seed * 31 + $i * 17 + $w, $w, $h, $base, $swell, $waves * $scale) . '"/>';
        }
        $out .= '</svg>';
    }
    $out .= '<div class="scene__reflection"></div>';
    return $out . '</div>';
}
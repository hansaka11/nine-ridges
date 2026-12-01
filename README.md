# Nine Ridges: hotel landing page

A one-page hotel site in plain HTML, CSS, JavaScript and PHP. No database, no build step, no libraries.
The sample hotel is a fictional tea-estate hotel in Sri Lanka. Replace the content in `config.php` with your own.

The page opens on a sky that shows the hotel's real local time. Guests can drag the time dial to see the valley at any hour.
A booking request form saves each request on your server and can also email it to you.

## Run it on your computer

You need PHP 8.0 or newer.

    cd hotel-landing
    php -S localhost:8000

Open http://localhost:8000.

To preview a time of day, add it to the address: http://localhost:8000/?time=18:20

## Change the content

Everything a hotel owner edits is in `config.php`:

- name, page title, description, web address, time zone and currency
- the headline and the sentence under it
- the rooms: name, which way they face, size, bed, number of guests, price
- "A day here": the times and what happens
- address, phone, email, check-in and check-out times
- email notifications for booking requests

Replace these sample values before you publish: phone, email, address, prices and the `url`.

## Add your own photos

The page draws its own pictures until you add photos. Put files in `assets/img/` with these names
(`.jpg`, `.jpeg`, `.png`, `.webp` or `.avif`):

| File | What it replaces |
| --- | --- |
| `hero.jpg` | The animated sky at the top. The time dial is removed with it. |
| `east-room.jpg`, `ridge-suite.jpg`, `west-villa.jpg` | The window view for that room. The file name is the room's `id` in `config.php`. |

Photos need no other change. Set `photo_alt` in `config.php` to describe the hero photo.

## Booking requests

The form asks for dates, guests and contact details, and sends a request. It is a request, not a confirmed booking.
Each request:

1. is checked on the server (names, email, dates in the future, check-out after check-in, room capacity),
2. is saved as one line of JSON in `storage/enquiries.php`,
3. is emailed to you, if you turn that on.

To receive email, set `'enabled' => true` in the `mail` section of `config.php` and use a `from` address on your own domain.
Email uses PHP's `mail()` function, so your host must have it set up. Saving to the file works either way.

Protection built in: a hidden CSRF token, a hidden trap field for bots, a 10-second wait between requests from one visitor,
and header-safe email. Without JavaScript the form still works and the page reloads with the result.

### Reading the requests

Open `storage/enquiries.php` in a text editor. The first line is a guard that makes the web server answer "not found"
instead of showing the file. Every line after it is one request.

### Before you go live

- Make sure PHP can write to the `storage/` folder.
- This project has no `.htaccess`, so it behaves the same on every server. The guard line already keeps the file private.
  For stronger protection, move the file outside the web root and change the path in `booking.php` (search for `enquiries.php`).
- On nginx, also block the folder: `location /storage/ { deny all; }`
- Serve the site over HTTPS. The session cookie is marked `Secure` automatically when HTTPS is used.

## Change the look

- Page colours and fonts: the `:root` block at the top of `assets/css/style.css`.
- Sky colours through the day: the `SKY` table at the top of `assets/js/main.js`. Each row is one moment. Colours between rows are blended.
- Shape and number of ridges: `RIDGE_LAYERS` in `bootstrap.php`. Each row is one layer.
- Sunrise and sunset times: the `bodies()` function in `assets/js/main.js`.

## Files

    index.php            the page
    config.php           your content
    booking.php          receives the booking form
    bootstrap.php        small helpers, and the code that draws the ridges
    assets/css/style.css
    assets/js/main.js    time dial, request bar, form
    assets/fonts/        Besley and Hanken Grotesk (SIL Open Font License, licenses included)
    assets/img/          your photos go here
    storage/             saved booking requests

## Good to know

- With JavaScript off, the page still reads and works: the sky shows a fixed golden-hour scene and the time dial is hidden.
- Motion is reduced for visitors who ask for it in their system settings.
- Tested in Chrome with PHP 8.3. The layout is responsive from 320 px wide to large desktop screens.

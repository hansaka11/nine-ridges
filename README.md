# Nine Ridges

This repository includes a static Vercel build of the hotel site, plus the original PHP version for local or PHP-hosted use. The Vercel build publishes only `public/index.html` and the required assets from `assets/`.

## Deploy through GitHub

1. Push this repository to GitHub.
2. In Vercel, choose **Add New → Project** and import the repository.
3. Keep the build settings from `vercel.json`: `npm run build` and output directory `dist`.
4. Deploy. Vercel can then create preview deployments for pull requests and production deployments from the configured branch.

The GitHub Actions workflow runs the build and tests on pushes and pull requests.

## Booking requests

The static page posts the booking form to `/api/booking`. The endpoint currently returns **503** and does not accept or store requests: a persistent database and an email provider have not been selected yet. Choose those services before advertising online requests, then implement their integrations in `api/booking.js` and add credentials as Vercel environment variables.

The original `booking.php` endpoint uses PHP sessions, local-file storage, and optional `mail()`. Those features are not included in the Vercel deployment; Vercel Functions do not provide persistent local storage.

## Updating the site

- Edit `public/index.html` for the deployed page's copy and markup.
- Edit `assets/css/style.css` and `assets/js/main.js` for its appearance and behavior.
- Add images to `assets/img/`; the build copies the complete `assets/` directory.
- Run `npm run build` to generate `dist/` and `npm test` to validate the deployment setup.

The PHP pages and `config.php` remain for the original PHP-hosted version. They are not used to generate the Vercel static page, so content changes for Vercel must be made in `public/index.html`.

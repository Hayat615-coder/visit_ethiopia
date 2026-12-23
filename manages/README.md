# Visit Ethiopia backend

## Local setup

1. Start Apache and MySQL from the XAMPP control panel.
2. Open phpMyAdmin at `http://localhost/phpmyadmin`, import `schema.sql`, and run it. This creates the `visit_ethiopia` database, the tables, and the six current adventure listings.
3. The default local connection uses MySQL on `127.0.0.1` with user `root` and an empty password. For a different MySQL setup, set `VISIT_ETHIOPIA_DB_HOST`, `VISIT_ETHIOPIA_DB_NAME`, `VISIT_ETHIOPIA_DB_USER`, and `VISIT_ETHIOPIA_DB_PASSWORD` in the Apache environment.
4. Open `http://localhost/manages/setup-admin.php` on the same computer to create the first admin account. Use a unique password with at least 12 characters. The setup page is localhost-only and is disabled after the first account is created; remove `setup-admin.php` after setup.
5. Open `http://localhost/manages/manageAdventure.php` to add, edit, publish, and hide adventures, and to confirm or cancel booking requests.
6. Serve `visitEthiopia/html/visitEthiopia.html` from Live Server on `http://localhost:5501`. The page loads adventures and submits bookings to `http://localhost/manages/api/`. If Apache uses another host or port, update `API_BASE_URL` in `visitEthiopia/assets/js/visitEthiopia.js`.

The public API permits browser requests from localhost and Live Server's default port `5501`. To use another frontend origin, set `VISIT_ETHIOPIA_ALLOWED_ORIGINS` to a comma-separated list of exact origins, including the scheme and port (for example `https://example.com`). Do not use `*` for a deployed site.

Bookings are stored as `pending` requests; no payment is collected. Admins can update each request to `confirmed` or `cancelled`.

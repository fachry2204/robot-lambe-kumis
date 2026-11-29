# Deployment — Plesk AlmaLinux 9

## Target
- Application URL: https://lk.usergw.web.id
- Public media base URL: https://lk.usergw.web.id/media
- Repository: https://github.com/fachry2204/robot-lambe-kumis
- Branch: main

## Plesk preparation
1. Add the subdomain `lk.usergw.web.id` in Plesk if it has not been created.
2. Enable SSL/TLS and issue a Let's Encrypt certificate.
3. Point the subdomain document root to the built frontend's `dist` directory for the current Vue prototype.
4. For the Laravel production deployment, point the application web root to Laravel's `public` directory. Do not expose the repository root, `.env`, `storage`, or source files.
5. Configure PHP version and extensions compatible with the chosen Laravel release.
6. Create a MySQL database and a least-privilege database user in Plesk.
7. Configure environment variables in the server, never in Git.
8. Configure a persistent queue worker and scheduler after the backend is installed.

## Current implementation status
The repository currently contains a Vue/Vite dashboard prototype and project documentation. The Laravel backend, database migrations, API endpoints, media delivery, and Buffer publishing integration are not implemented yet. Do not point a production Laravel web root at this repository until those pieces exist.

## Media security
- Store originals outside the public web root.
- Serve only approved publication assets through controlled HTTPS routes or a dedicated media subdomain.
- Validate MIME type, file size, and generated filenames.
- Never execute uploaded files.
- Do not publish content to Buffer until an explicit approval record exists.

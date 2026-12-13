# PHP-Dashboard

Legacy PHP/MySQL reporting dashboard. **For local evaluation only.** Authentication, parameterized management queries, CSRF tokens, and server-side authorization have been hardened. Further review is required before any production deployment.

## Requirements and configuration

- PHP 8.1+ with mysqli/mysqlnd and sessions; MySQL/MariaDB.
- HTTPS and a private application network outside localhost.
- Import schema from bdmw.sql into a disposable development database.
- Configure DB_HOST (default localhost), DB_NAME (default bdmw), DB_USER (required), DB_PASSWORD (required) in the PHP process environment. Create a least-privileged database user, **never root**.
- Never put real credentials, personal information, or transaction data in committed files.

## Existing database upgrade

**Back up your database first.** Prior code stored user passwords in plaintext. The historical SQL dump also included user and transaction sample rows; the current dump no longer contains INSERT data. The new login only accepts password hashes.

1. From a private shell with DB credentials in the process environment, run: php scripts/migrate-passwords.php (once only).
2. This hashes nonblank plaintext passwords and skips already hashed values; blank passwords stay disabled. Require all existing users to change their passwords to new unique strong values after migration.
3. For a fresh database with no administrator, set temporary DASHBOARD_ADMIN_NAME, DASHBOARD_ADMIN_EMAIL, and DASHBOARD_ADMIN_PASSWORD (12–72 bytes) in a secure local CLI environment. Then run php scripts/create-admin.php and clear those variables immediately.
4. Before deploying to an existing database, apply database/20261213_login_throttling.sql using a privileged migration account. The app's own database account should not require schema-changing permissions.
5. Open auth-signin.php; sign in using username and password, not a supplied role.

Run the CLI scripts on a trusted host and NEVER via a web server. Do not place actual passwords in shell history. If the publicly committed demo password was reused anywhere, rotate it immediately. Removing sample rows from the latest commit does not erase them from old Git history.

## Security changes and limitations

- Password hashing and verification use PHP's password_hash/password_verify.
- Login regenerates the session ID; session cookies are HttpOnly and SameSite=Lax, with Secure on HTTPS.
- Management requests verify CSRF tokens and require a database-verified Admin role.
- User, area, terminal, and date-filtered report queries use prepared parameters.
- Authenticated reports and export endpoints have server-side access checks.
- Review legacy PDF/XLS/HTML templates, output encoding, access logging, brute-force controls, and database privileges before going live. This patch has not fully audited all those areas.

## Validation

GitHub Actions runs PHP syntax checks. Also test against a disposable MySQL database: valid login, bad login, legacy plaintext account rejection, missing or tampered CSRF (403), non-admin management denial (403), user/area/terminal changes, SQL-injection inputs, and date-filter report behavior. The workflow is **not** a full database-backed integration test.

The detailed legacy XLS endpoints have been changed to allowlisted CSV exports. They exclude card, account, payment-information and working-key fields, escape spreadsheet formulas, and limit exports to 10,000 records. Use server-side network restrictions and retention controls for any sensitive datasets.

Login attempts are persistently limited to five failures per username/IP bucket per 15-minute window. Deploy an upstream IP-wide rate limiter as well and monitor account-guessing attacks.

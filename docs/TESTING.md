# Manual test plan

## Local setup
- Start Apache and MySQL in XAMPP.
- Import `database/schema.sql`.
- Copy `.env.example` to `.env`.
- Open the local app URL.

## Functional tests
1. Register with valid name, unique email, 10–15 digit phone and password of at least 8 characters.
2. Confirm the demo OTP is displayed and a delivery record is written to `storage/otp.log`.
3. Enter the correct OTP; dashboard should show email verified.
4. Log out and log in with the registered credentials.
5. Request SMS verification from dashboard; demo OTP should be shown and phone status should update after verification.
6. Enter a wrong OTP; it should fail. Repeat until the configured attempt limit is reached.
7. Try resend immediately; cooldown should block it.
8. Try duplicate email registration; it should show a friendly error.
9. Submit a form without a valid CSRF token; request should be rejected.

## Provider integration
- Email SMTP and MSG91 require credentials and provider-side configuration. Test using accounts you control and check provider delivery logs.
- A successful API request does not guarantee that a carrier delivered an SMS; verify delivery status in the provider dashboard.

## Automated checks
Run PHP syntax checks on every PHP file. The project also requires the `pdo_mysql` PHP extension for database access and `curl` for MSG91.

# 02. Sign in

Phase 1. Status: done.

As the owner, I want to be the only person who can open the app, so that my
transactions are not readable by anything else on my computer.

## Acceptance criteria

- [x] A guest who opens any page is sent to the login page.
- [x] The owner signs in with email and password.
- [x] `php artisan fingerprint:owner` creates or updates the one account
      from `OWNER_NAME`, `OWNER_EMAIL` and `OWNER_PASSWORD_HASH`.
- [x] The command refuses a plain-text password, a hash with more rounds
      than the app uses, missing settings, and a second user.
- [x] The command leaves two-factor settings alone.
- [x] Registration, password reset and profile changes do not exist: their
      addresses answer 404.
- [x] Sign-in attempts are limited per email and address, and per address.
- [x] Two-factor sign-in can be turned on in Settings.
- [x] Every page carries a strict Content-Security-Policy with a nonce, as
      a header and as a meta tag.
- [x] Every response asks search engines not to index it.
- [x] The session cookie is HttpOnly and SameSite=Lax.

## Notes

See decisions 0004 and 0005.

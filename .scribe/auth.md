# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer {YOUR_TOKEN}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

Get a token from `POST /api/v1/auth/login` or `POST /api/v1/auth/register-club`. Send it as `Authorization: Bearer <token>`.

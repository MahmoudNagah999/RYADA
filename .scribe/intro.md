# Introduction

Multi-tenant API for sports clubs and academies: players, staff, training, membership plans, player subscriptions and payments.

<aside>
    <strong>Base URL</strong>: <code>http://localhost:8080</code>
</aside>

Every route lives under `/api/v1`. Responses are JSON.

## Authentication
Use a Sanctum bearer token from `POST /auth/login` or `POST /auth/register-club`. A token can carry the abilities `read` and/or `write` (omitted at login means both). Abilities only cap a token: what a user may really do depends on the club role (owner, coach, staff, referee).

## Clubs (tenancy)
The club comes from the token. You never send a club id. An id that belongs to another club is answered as `404`. A suspended club gets `403` (`club.suspended`) and an expired SaaS plan gets `402` (`subscription.expired`); `GET /auth/me` still works in both cases.

## Language
Send `Accept-Language: ar` or `en` on every request. The response carries `Content-Language`. Branch on the error `code`, never on `message`.

## Errors
Every error is `{"code": "...", "message": "..."}`. Validation errors (`422`) add an `errors` object.

## Formats
Dates are ISO 8601 in UTC. Money is an integer in cents (`price_cents`, `amount_cents`). Lists are paginated with `per_page` (default 25, max 100).

## Rate limits
120 requests/min per user (60/min per IP for guests). Login: 5/min per email and IP, 20/min per IP. Register club: 10/hour per IP. Too many requests returns `429` with `Retry-After`.


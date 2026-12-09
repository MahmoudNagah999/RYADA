# API error codes

Every API error contains a stable `code` and a localized `message`. Send `Accept-Language: en` or `Accept-Language: ar`; clients should branch on `code`, not on the translated message. The English messages below match `lang/en/errors.php`; Arabic translations are in `lang/ar/errors.php`.

Validation errors return HTTP `422` with `code: "validation.failed"` and an `errors` object keyed by field. Other domain-rule `422` responses contain `code` and `message` without `errors`.

## HTTP 401 — Unauthenticated

| Code | English message |
| --- | --- |
| `auth.invalid_credentials` | The provided credentials are incorrect. |
| `http.unauthenticated` | You are not authenticated. |

## HTTP 402 — Subscription expired

| Code | English message |
| --- | --- |
| `subscription.expired` | This club's subscription has expired. Please renew it to continue. |

## HTTP 403 — Forbidden

| Code | English message |
| --- | --- |
| `tenant.no_club` | Your account is not linked to a club. |
| `http.forbidden` | You are not allowed to perform this action. |
| `club.suspended` | This club is suspended. Please contact support. |
| `plan.players_limit_reached` | Your plan allows up to :max players. Upgrade your plan to add more. |
| `plan.coaches_limit_reached` | Your plan allows up to :max coaches. Upgrade your plan to add more. |

## HTTP 404 — Not found

| Code | English message |
| --- | --- |
| `http.not_found` | The requested resource was not found. |

## HTTP 405 — Method not allowed

| Code | English message |
| --- | --- |
| `http.method_not_allowed` | This method is not allowed for this endpoint. |

## HTTP 409 — Conflict

| Code | English message |
| --- | --- |
| `staff.invitation_pending` | A pending invitation already exists for this email address. |

## HTTP 422 — Invalid request or domain rule

| Code | English message |
| --- | --- |
| `player.limit_reached` | Your plan allows a maximum of :max players. |
| `validation.failed` | The given data was invalid. |
| `plan.inactive` | This plan is not available. |
| `staff.email_taken` | This email address is already registered. |
| `staff.invitation_invalid` | This invitation is invalid or has expired. |
| `staff.cannot_remove_self` | You cannot remove your own account. |
| `staff.cannot_remove_owner` | An Owner cannot be removed. |
| `staff.cannot_change_owner_role` | An Owner role cannot be changed. |
| `staff.owner_role_not_assignable` | The Owner role cannot be assigned through staff management. |
| `staff.last_owner_required` | The club must have at least one Owner. |
| `player.national_id_invalid` | The national ID is not valid. |
| `player.national_id_mismatch` | The birth date or gender does not match the national ID. |
| `player.national_id_taken` | A player with this national ID already exists in your club. |
| `player.birth_data_required` | Birth date and gender are required when no national ID is given. |
| `player.has_subscriptions` | This player has subscriptions and cannot be deleted. Cancel them first. |
| `sport.inactive` | This sport is not available. |
| `player.sport_not_offered` | This sport is not offered by your club. |
| `player.sport_has_enrollments` | This sport still has enrolled players. Unenroll them first. |
| `player.sport_has_groups` | The player is still in a training group of this sport. Remove them from the group first. |
| `membership_plan.sport_not_offered` | Your club does not offer this sport. |
| `membership_plan.name_taken` | A membership plan with this name already exists for this sport. |
| `membership_plan.discount_invalid` | The discount is not valid for this price. |
| `membership_plan.sport_has_active_plans` | This sport still has active membership plans. Deactivate them first. |
| `training_group.sport_not_offered` | Your club does not offer this sport. |
| `training_group.name_taken` | A training group with this name already exists for this sport. |
| `training_group.coach_invalid` | The selected coach must be a coach in your club. |
| `training_group.schedule_invalid` | Each training slot must end after it starts. |
| `training_group.schedule_overlap` | Training slots on the same day must not overlap. |
| `training_group.inactive` | This training group is not active. |
| `training_group.player_not_enrolled` | The player must be enrolled in the sport of this group first. |
| `training_group.sport_has_groups` | This sport still has active training groups. Deactivate them first. |
| `attendance.date_in_future` | Attendance cannot be recorded for a future date. |
| `attendance.player_not_in_group` | Every player must be a member of this training group. |
| `player_subscription.plan_inactive` | This membership plan is not active. |
| `player_subscription.player_not_enrolled` | The player must be enrolled in the sport of this plan first. |
| `player_subscription.overlap` | The player already has a non-cancelled subscription to this plan for an overlapping period. |
| `player_subscription.not_cancellable` | Only an active subscription can be cancelled. |
| `player_subscription.cannot_renew_cancelled` | A cancelled subscription cannot be renewed. |
| `player_subscription.already_cancelled` | This subscription is already cancelled. |
| `payment.subscription_cancelled` | A cancelled subscription cannot receive payments. |
| `payment.exceeds_outstanding` | The amount exceeds the outstanding balance of :outstanding cents. |
| `payment.date_in_future` | The payment date cannot be in the future. |
| `payment.already_voided` | This payment is already voided. |
| `payment.void_has_refunds` | A payment with refunds cannot be voided. |
| `payment.voided` | This payment has been voided. |
| `payment.refund_exceeds_payment` | The refund exceeds the refundable amount of :refundable cents. |

## HTTP 429 — Too many requests

| Code | English message |
| --- | --- |
| `http.too_many_requests` | Too many requests. Try again in :seconds seconds. |

The response includes the `Retry-After` header.

## HTTP 500 — Server error

| Code | English message |
| --- | --- |
| `server.error` | Something went wrong on our side. Please try again later. |

## Other HTTP errors

| Code | English message |
| --- | --- |
| `http.error` | The request could not be completed. |

`http.error` is the fallback for other HTTP exceptions; the response keeps the original HTTP status.

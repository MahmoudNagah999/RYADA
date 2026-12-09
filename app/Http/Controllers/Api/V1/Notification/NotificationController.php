<?php

namespace App\Http\Controllers\Api\V1\Notification;

use App\Domain\Notification\Actions\CountUnreadNotificationsAction;
use App\Domain\Notification\Actions\ListUserNotificationsAction;
use App\Domain\Notification\Actions\MarkAllNotificationsAsReadAction;
use App\Domain\Notification\Actions\MarkNotificationAsReadAction;
use App\Http\Requests\Notification\ListNotificationsRequest;
use App\Http\Resources\NotificationResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Notifications',
    'Manage the authenticated user\'s notification feed. Users can access only their own notifications; another user\'s notification returns `404`. Requests require an active club subscription; suspended clubs receive `403 club.suspended` and expired club plans receive `402 subscription.expired`.'
)]
class NotificationController
{
    #[Endpoint(
        'List notifications',
        'Return the authenticated user\'s notifications, newest first. Use `unread=true` to filter unread items; the page size defaults to 25 and is capped at 100. Notification messages follow the requested locale, so clients should branch on the stable `code`.'
    )]
    #[ResponseFromFile('.scribe/responses/notifications/list-200.json', 200, description: 'The current user\'s notification page.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/notifications/query-validation-422.json', 422, description: 'A query filter is invalid.')]
    public function index(
        ListNotificationsRequest $request,
        ListUserNotificationsAction $action,
    ): AnonymousResourceCollection {
        return NotificationResource::collection($action->execute($this->user($request), $request->toData()));
    }

    #[Endpoint(
        'Get unread notification count',
        'Return the number of unread notifications belonging to the authenticated user.'
    )]
    #[ResponseFromFile('.scribe/responses/notifications/unread-count-200.json', 200, description: 'The unread notification count.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    public function unreadCount(
        Request $request,
        CountUnreadNotificationsAction $action,
    ): JsonResponse {
        return new JsonResponse(['data' => ['unread' => $action->execute($this->user($request))]]);
    }

    #[Endpoint(
        'Mark a notification as read',
        'Mark one of the authenticated user\'s notifications as read. This is idempotent; an unknown notification or one belonging to another user returns `404`.'
    )]
    #[ResponseFromFile('.scribe/responses/notifications/read-200.json', 200, description: 'The notification with its read timestamp.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or another user\'s notification.')]
    public function read(
        Request $request,
        string $notification,
        MarkNotificationAsReadAction $action,
    ): NotificationResource {
        return new NotificationResource($action->execute($this->user($request), $notification));
    }

    #[Endpoint(
        'Mark all notifications as read',
        'Mark all unread notifications belonging to the authenticated user as read. The response count is zero when there are no unread notifications.'
    )]
    #[ResponseFromFile('.scribe/responses/notifications/read-all-200.json', 200, description: 'The number of notifications marked as read.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    public function readAll(
        Request $request,
        MarkAllNotificationsAsReadAction $action,
    ): JsonResponse {
        return new JsonResponse(['data' => ['marked' => $action->execute($this->user($request))]]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_if(! $user instanceof User, 401);

        return $user;
    }
}

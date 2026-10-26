<?php

namespace App\Services\Announcement;

use App\Models\Announcement\Announcement;
use App\Models\Announcement\AnnouncementUser;
use App\Services\Notification\NotificationService;
use App\Enums\NotificationTypeEnum;
use Illuminate\Http\UploadedFile;

class AnnouncementService
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function create(array $data, ?UploadedFile $file = null)
    {
        $filePath = null;
        $fileName = null;
        $fileType = null;
        // Handle file upload
        if ($file) {
            $fileName = $file->getClientOriginalName();
            $fileType = $file->getClientMimeType();
            $filePath = $file->store('announcements', 'public');
        }

        // Create announcement
        $announcement = Announcement::create([
            'title' => $data['title'],
            'type' => $data['type'],
            'message' => $data['message'],
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_type' => $fileType,
            'created_by' => auth()->id(),
            'is_active' => $data['is_active'] ?? 1,
            'start_at' => $data['start_at'] ?? null,
            'end_at' => $data['end_at'] ?? null,
        ]);

        if (!empty($data['tagged_users'])) {

            $newUserIds = $data['tagged_users'];

            $existingUserIds = AnnouncementUser::where('announcement_id', $announcement->id)
                ->pluck('user_id')
                ->toArray();

            $usersToAdd = array_values(array_diff($newUserIds, $existingUserIds));
            $usersToRemove = array_values(array_diff($existingUserIds, $newUserIds));

            if (count($usersToAdd) === count($usersToRemove) && count($usersToAdd) > 0) {
                $rowsToUpdate = AnnouncementUser::where('announcement_id', $announcement->id)
                    ->whereIn('user_id', $usersToRemove)
                    ->get();

                foreach ($rowsToUpdate as $index => $row) {
                    $newUserId = $usersToAdd[$index] ?? null;

                    if ($newUserId) {
                        $row->update([
                            'user_id' => $newUserId
                        ]);

                        $this->notificationService->notify(
                            userId: $newUserId,
                            title: $this->announcementTitle($announcement->type),
                            message: $announcement->title,
                            type: NotificationTypeEnum::ANNOUNCEMENT_CREATED,
                            notifiableType: 'announcements',
                            notifiableId: $announcement->id
                        );
                    }
                }
            } else {

                if (!empty($usersToRemove)) {
                    AnnouncementUser::where('announcement_id', $announcement->id)
                        ->whereIn('user_id', $usersToRemove)
                        ->delete();
                }

                if (!empty($usersToAdd)) {
                    $insertData = [];

                    foreach ($usersToAdd as $userId) {
                        $insertData[] = [
                            'announcement_id' => $announcement->id,
                            'user_id' => $userId,
                        ];

                        $this->notificationService->notify(
                            userId: $userId,
                            title: $this->announcementTitle($announcement->type),
                            message: $announcement->title,
                            type: NotificationTypeEnum::ANNOUNCEMENT_CREATED,
                            notifiableType: 'announcements',
                            notifiableId: $announcement->id
                        );
                    }

                    AnnouncementUser::insert($insertData);
                }
            }
        }


        return [
            'success' => true,
            'message' => 'Announcement created successfully',
            'data' => $announcement
        ];
    }


    private function announcementTitle(?string $type): string
    {
        return match ($type) {
            'scheme' => 'New Scheme',
            'discount' => 'New Discount',
            'rcp' => 'New RCP',
            default => 'New Announcement',
        };
    }

    public function list($request)
    {
        try {
            $page = $request->page ?? 1;
            $limit = $request->limit ?? 10;

            $query = Announcement::query()
                ->leftJoin('users', 'announcements.created_by', '=', 'users.id')
                ->select(
                    'announcements.*',
                    'users.user_name as created_by'
                );

            $total = $query->count();

            $announcements = $query->skip(($page - 1) * $limit)
                ->take($limit)
                ->get();

            return [
                'status' => 'success',
                'message' => 'Announcement list',
                'data' => $announcements,
                'meta' => [
                    'total' => $total,
                    'active_page' => (int) $page,
                    'limit' => (int) $limit,
                    'pages' => ceil($total / $limit)
                ]
            ];
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}

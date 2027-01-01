<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SyncedEntity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    private const ENTITY_TYPES = [
        'tasks',
        'reminders',
        'my_week_days',
        'my_week_types',
        'my_week_actions',
        'my_week_comments',
        'my_shift_settings',
        'my_shift_days',
    ];

    public function sync(Request $request)
    {
        $userId = $request->user()->id;
        $lastSyncTime = (int) $request->input('lastSyncTime', 0);
        $changes = $request->input('changes', []);

        DB::transaction(function () use ($changes, $userId) {
            foreach (self::ENTITY_TYPES as $type) {
                $items = $changes[$type] ?? [];
                if (!is_array($items)) continue;

                foreach ($items as $item) {
                    if (!isset($item['id'], $item['updatedAt'])) continue;

                    $existing = SyncedEntity::where('user_id', $userId)
                        ->where('entity_id', $item['id'])
                        ->first();

                    if (!$existing || (int)$item['updatedAt'] > (int)$existing->updated_at) {
                        SyncedEntity::updateOrCreate(
                            ['user_id' => $userId, 'entity_id' => $item['id']],
                            [
                                'entity_type' => $type,
                                'data' => json_encode($item),
                                'updated_at' => (int) $item['updatedAt'],
                                'is_deleted' => !empty($item['isDeleted']) ? 1 : 0,
                            ]
                        );
                    }
                }
            }
        });

        $rows = SyncedEntity::where('user_id', $userId)
            ->where('updated_at', '>', $lastSyncTime)
            ->get();

        $serverChanges = [];
        foreach ($rows as $row) {
            $serverChanges[$row->entity_type][] = json_decode($row->data, true);
        }

        return response()->json([
            'success' => true,
            'serverTime' => (int) round(microtime(true) * 1000),
            'changes' => $serverChanges,
        ]);
    }

    public function purge(Request $request)
    {
        $userId = $request->user()->id;
        $olderThanMs = $request->input('olderThanMs');

        $query = SyncedEntity::where('user_id', $userId)->where('is_deleted', 1);

        if ($olderThanMs !== null) {
            $cutoff = (int) round(microtime(true) * 1000) - (int) $olderThanMs;
            $query->where('updated_at', '<', $cutoff);
        }

        $deleted = $query->delete();

        return response()->json(['success' => true, 'deletedCount' => $deleted]);
    }

    public function resetShift(Request $request)
    {
        $userId = $request->user()->id;

        $deleted = SyncedEntity::where('user_id', $userId)
            ->whereIn('entity_type', ['my_shift_days', 'my_shift_settings'])
            ->delete();

        return response()->json(['success' => true, 'deletedCount' => $deleted]);
    }

    public function checkShiftClean(Request $request)
    {
        $userId = $request->user()->id;

        $query = SyncedEntity::where('user_id', $userId)
            ->whereIn('entity_type', ['my_shift_days', 'my_shift_settings']);

        $count = (clone $query)->count();
        $rows = $query->get(['entity_id', 'entity_type', 'is_deleted', 'updated_at']);

        return response()->json([
            'ok' => $count === 0,
            'count' => $count,
            'rows' => $rows,
        ]);
    }
}
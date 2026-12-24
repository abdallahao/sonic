<?php

namespace App\Services\Panel;

use Illuminate\Support\Facades\DB;

final class PermissionManagement
{
    public function storeGroup(array $data): void
    {
        DB::table('um_permission_groups')->insert([
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'],
            'parent_id' => $data['parent_id'] ?? null,
            'order_no' => $data['order_no'] ?? 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function updateGroup(object $row, array $data): void
    {
        DB::table('um_permission_groups')->where('id', $row->id)->update([
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'],
            'parent_id' => $data['parent_id'] ?? null,
            'order_no' => $data['order_no'] ?? 0,
            'updated_at' => now(),
        ]);
    }

    public function destroyGroup(object $row): void
    {
        DB::transaction(function () use ($row): void {
            DB::table('um_permission_groups')->where('parent_id', $row->id)->update(['parent_id' => null]);
            DB::table('um_permissions')->where('group_id', $row->id)->update(['group_id' => null]);
            DB::table('um_permission_groups')->where('id', $row->id)->delete();
        });
    }

    public function findGroup(string $id): object
    {
        $row = ctype_digit($id)
            ? DB::table('um_permission_groups')->where('id', (int) $id)->first()
            : null;

        abort_if($row === null, 404);

        return $row;
    }

    public function groupTree(): array
    {
        $groups = DB::table('um_permission_groups')
            ->orderBy('order_no')
            ->orderBy('id')
            ->get();

        $byParent = $groups->groupBy(fn (object $group): int => (int) ($group->parent_id ?? 0));
        $rows = [];
        $seen = [];

        $walk = function (int $parentId, int $depth) use (&$walk, &$rows, &$seen, $byParent): void {
            foreach ($byParent->get($parentId, []) as $group) {
                if (isset($seen[$group->id])) {
                    continue;
                }
                $seen[$group->id] = true;
                $rows[] = ['group' => $group, 'depth' => $depth];
                $walk((int) $group->id, $depth + 1);
            }
        };

        $walk(0, 0);

        foreach ($groups as $group) {
            if (! isset($seen[$group->id])) {
                $seen[$group->id] = true;
                $rows[] = ['group' => $group, 'depth' => 0];
            }
        }

        return $rows;
    }

    public function descendantIds(int $groupId): array
    {
        $children = DB::table('um_permission_groups')
            ->get(['id', 'parent_id'])
            ->groupBy(fn (object $group): int => (int) ($group->parent_id ?? 0));

        $result = [];
        $stack = [$groupId];

        while ($stack !== []) {
            $id = (int) array_pop($stack);

            foreach ($children->get($id, []) as $child) {
                $childId = (int) $child->id;

                if ($childId === $groupId || in_array($childId, $result, true)) {
                    continue;
                }

                $result[] = $childId;
                $stack[] = $childId;
            }
        }

        return $result;
    }
}

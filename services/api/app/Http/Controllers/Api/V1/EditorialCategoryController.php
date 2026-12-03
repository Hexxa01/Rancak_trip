<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\EcosystemEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EditorialCategoryController
{
    public function index(Request $r, string $kind)
    {
        $rows = DB::table('editorial_categories')->where('kind', $kind);
        if (! $r->is('*/administration/*')) {
            $rows->where('active', true);
        }

        return ['data' => $rows->orderBy('position')->orderBy('name')->get(['id', 'code', 'name', 'active', 'position'])];
    }

    public function save(Request $r, string $kind, ?int $id = null)
    {
        $v = $r->validate(['name' => 'required|string|max:100', 'position' => 'required|integer|between:0,10000', 'active' => 'required|boolean', 'reason' => 'required|string|max:500']);

        return DB::transaction(function () use ($r, $kind, $id, $v) {
            $values = ['name' => $v['name'], 'position' => $v['position'], 'active' => $v['active'], 'updated_at' => now()];
            if ($id) {
                $q = DB::table('editorial_categories')->where(['id' => $id, 'kind' => $kind]);
                abort_unless($q->lockForUpdate()->first(), 404);
                $q->update($values);
            } else {
                abort_if(DB::table('editorial_categories')->where(['kind' => $kind, 'code' => $v['name']])->exists(), 409);
                $id = DB::table('editorial_categories')->insertGetId($values + ['kind' => $kind, 'code' => $v['name'], 'created_at' => now()]);
            }
            EcosystemEvents::record($r, 'kategori_editorial_diubah', 'editorial_category', $id, ['reason' => $v['reason']]);

            return ['data' => DB::table('editorial_categories')->find($id)];
        });
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BusinessEntry;
use App\Models\Destination;
use App\Models\DestinationReview;
use App\Models\EditorialEntry;
use App\Models\MediaAsset;
use App\Support\EcosystemEvents;
use App\Support\MediaGallery;
use App\Support\PartnerEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CaseController
{
    private function resource(string $type, string $id, bool $public)
    {
        abort_unless($type === 'media' ? Str::isUuid($id) : ctype_digit($id) && strlen($id) < 19, 404);
        $query = match ($type) {
            'destination' => $public ? Destination::published() : Destination::query(),
            'profile','product' => ($public ? BusinessEntry::visible() : BusinessEntry::query())->where('kind', $type),
            'media' => MediaAsset::query(),
            'review' => DestinationReview::when($public, fn ($q) => $q->whereNull('moderation_reason')->whereIn('destination_id', Destination::published()->select('id'))),
            'event','news','culture' => ($public ? EditorialEntry::visible() : EditorialEntry::query())->where('kind', $type),
            default => abort(404),
        };
        $item = $query->lockForUpdate()->findOrFail($id);
        abort_if($public && $type === 'media' && ! MediaGallery::visible($item), 404);

        return $item;
    }

    public function submit(Request $r)
    {
        $admin = $r->is('*/administration/*');
        $v = $r->validate(['resource_type' => 'required|in:destination,profile,product,media,review,event,news,culture', 'resource_id' => 'required|string|max:50', 'category' => 'required|in:informasi,spam,tidak_pantas,penyamaran,hak_cipta,duplikat,kontak,berbahaya,lainnya', 'description' => 'required|string|max:2000']);

        return DB::transaction(function () use ($r, $v, $admin) {
            $type = $v['resource_type'];
            $id = $v['resource_id'];
            $id = (string) $this->resource($type, $id, ! $admin)->getKey();
            $q = DB::table('moderation_cases');
            $case = (clone $q)->where(['resource_type' => $type, 'resource_id' => $id])->whereIn('status', ['open', 'under_review'])->lockForUpdate()->first();
            $caseId = $case?->id ?? $q->insertGetId(['resource_type' => $type, 'resource_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            if (! $case) {
                EcosystemEvents::record($r, 'kasus_baru', 'case', $caseId, [], EcosystemEvents::admins(), 'SUPER_ADMIN');
            }
            if ($admin) {
                EcosystemEvents::record($r, 'temuan_admin', 'case', $caseId, ['reason' => $v['description']]);

                return ['data' => ['id' => $caseId]];
            }
            $where = ['case_id' => $caseId, 'user_id' => $r->user()->id];
            abort_if(DB::table('content_reports')->where($where)->exists(), 409);
            $report = DB::table('content_reports')->insertGetId($where + ['category' => $v['category'], 'description' => $v['description'], 'created_at' => now(), 'updated_at' => now()]);
            EcosystemEvents::record($r, 'laporan_baru', 'case', $caseId, [], EcosystemEvents::admins(), 'SUPER_ADMIN');

            return response()->json(['data' => ['id' => $report, 'status' => $case?->status ?? 'open']], 201);
        });
    }

    public function mine(Request $r)
    {
        return DB::table('content_reports as r')->join('moderation_cases as c', 'r.case_id', '=', 'c.id')->where('r.user_id', $r->user()->id)->orderByDesc('r.id')->paginate(20, ['r.id', 'r.category', 'r.description', 'r.created_at', 'c.resource_type', 'c.resource_id', 'c.status', 'c.resolution']);
    }

    public function reviewIndex(Request $r)
    {
        $v = $r->validate(['destination_id' => 'sometimes|integer', 'rating' => 'sometimes|integer|between:1,5', 'restricted' => 'sometimes|boolean']);
        $q = DB::table('destination_reviews')->select('id', 'destination_id', 'rating', 'body', 'moderation_reason', 'created_at', 'edited_at')->whereNull('deleted_at');
        foreach (['destination_id', 'rating'] as $k) {
            if (isset($v[$k])) {
                $q->where($k, $v[$k]);
            }
        }
        if (isset($v['restricted'])) {
            $q->whereNull('moderation_reason', 'and', $r->boolean('restricted'));
        }

        return $q->orderByDesc('id')->paginate(30);
    }

    public function index(Request $r)
    {
        $v = $r->validate(['status' => 'sometimes|in:open,under_review,resolved,dismissed']);

        return DB::table('moderation_cases')->when(isset($v['status']), fn ($q) => $q->where('status', $v['status']))->orderByDesc('id')->paginate(30);
    }

    public function detail(int $id)
    {
        $case = DB::table('moderation_cases')->find($id);
        abort_unless($case, 404);

        return ['data' => $case, 'reports' => DB::table('content_reports')->where('case_id', $id)->orderBy('id')->paginate(20), 'history' => DB::table('partner_events')->where('details->resource_type', 'case')->where('details->resource_id', (string) $id)->orderByDesc('id')->limit(100)->get()];
    }

    public function action(Request $r, int $id, string $action)
    {
        $v = $r->validate(['reason' => 'required|string|max:1000']);

        return DB::transaction(function () use ($r, $id, $action, $v) {
            $q = DB::table('moderation_cases')->where('id', $id);
            $item = $q->first();
            abort_unless($item, 404);
            $target = in_array($action, ['hide', 'restore'], true) ? $this->resource($item->resource_type, $item->resource_id, false) : null;
            $case = $q->lockForUpdate()->first();
            abort_unless(in_array($case->status, ['open', 'under_review'], true), 409);
            $end = in_array($action, ['resolve', 'dismiss'], true);
            $status = $end ? ($action === 'resolve' ? 'resolved' : 'dismissed') : 'under_review';
            $q->update(['assigned_admin_id' => $r->user()->id, 'status' => $status, 'updated_at' => now(), 'resolved_at' => $end ? now() : null, 'resolution' => $end ? $v['reason'] : null]);
            if ($target) {
                abort_if(($action === 'hide') === ($target->moderation_reason !== null), 409);
                $target->moderation_reason = $action === 'hide' ? $v['reason'] : null;
                $target->save();
                if ($target->organization_id) {
                    PartnerEvents::record($r, $target->organization_id, 'konten_'.$action, details: ['resource_type' => $case->resource_type, 'resource_id' => $case->resource_id, 'reason' => $v['reason']], notify: true);
                } elseif ($target instanceof DestinationReview) {
                    EcosystemEvents::record($r, 'ulasan_'.$action, 'review', $target->id, [], [$target->user_id]);
                }
            }
            EcosystemEvents::record($r, 'kasus_'.$action, 'case', $id, $v);
            if ($end) {
                foreach (DB::table('content_reports')->where('case_id', $id)->get() as $report) {
                    EcosystemEvents::record($r, 'laporan_ditutup', 'report', $report->id, ['status' => $status], [$report->user_id]);
                }
            }

            return ['data' => $q->first()];
        });
    }
}

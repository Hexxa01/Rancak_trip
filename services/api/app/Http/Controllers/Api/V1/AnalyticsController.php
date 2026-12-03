<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BusinessEntry;
use App\Models\Destination;
use App\Models\DestinationReview;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController
{
    private function period(Request $r): array
    {
        $v = $r->validate(['days' => 'sometimes|integer|in:1,7,30', 'region_id' => 'sometimes|integer|exists:regions,id']);
        $end = CarbonImmutable::now('Asia/Jakarta')->addDay()->startOfDay();

        return [$end->subDays($v['days'] ?? 7)->utc(), $end->utc()];
    }

    private function groups($q, string $field)
    {
        return $q->select($field.' as label')->selectRaw('count(*) AS total')->groupBy($field)->orderByDesc('total')->get();
    }

    private function activity($q, string $resource, array $period): array
    {
        $q->where('created_at', '>=', $period[0])->where('created_at', '<', $period[1]);

        return ['actions' => $this->groups(clone $q, 'action'), 'top' => (clone $q)->select($resource.' as resource_id')->selectRaw('count(*) AS total')->groupBy($resource)->orderByDesc('total')->orderBy($resource)->limit(10)->get(),
            'trend' => (clone $q)->selectRaw("date(created_at AT TIME ZONE 'Asia/Jakarta') as day, count(*) as total")->groupBy('day')->orderBy('day')->get()];
    }

    public function partner(Request $r, int $organization)
    {
        $merchant = $r->is('*/umkm/*');
        OrganizationController::authorized($r, $organization, $merchant ? 'UMKM' : 'POKDARWIS');
        $period = $this->period($r);
        if ($merchant) {
            $entries = BusinessEntry::where('organization_id', $organization);
            $activity = DB::table('business_activity')->whereIn('business_entry_id', (clone $entries)->select('id'));
            $products = (clone $entries)->where('kind', 'product')->select('id');
            $profiles = (clone $entries)->where('kind', 'profile')->select('id');
            $productStats = $this->activity((clone $activity)->whereIn('business_entry_id', $products), 'business_entry_id', $period);
            $profileStats = $this->activity((clone $activity)->whereIn('business_entry_id', $profiles), 'business_entry_id', $period);

            return ['product_count' => (clone $products)->count(), 'product_actions' => $productStats['actions'], 'profile_actions' => $profileStats['actions'], 'top_products' => $productStats['top']] + $this->activity($activity, 'business_entry_id', $period) + ['states' => $this->groups((clone $entries)->where('kind', 'product'), 'state')];
        }
        $dest = Destination::where('organization_id', $organization);
        $ids = (clone $dest)->select('id');
        $reviews = DestinationReview::whereNull('moderation_reason')->whereIn('destination_id', Destination::published()->where('organization_id', $organization)->select('id'));

        return $this->activity(DB::table('destination_activity')->whereIn('destination_id', $ids), 'destination_id', $period) + ['destination_count' => (clone $dest)->count(), 'states' => $this->groups(clone $dest, 'publication_status'), 'favorites' => DB::table('favorites')->whereIn('destination_id', $ids)->count(), 'reviews' => $reviews->count(), 'average_rating' => $reviews->avg('rating')];
    }

    public function overview(Request $r)
    {
        $period = $this->period($r);
        $region = $r->integer('region_id');
        $org = Organization::when($region, fn ($q) => $q->where('region_id', $region));
        $dest = Destination::when($region, fn ($q) => $q->where('region_id', $region));
        $entries = BusinessEntry::whereIn('organization_id', (clone $org)->select('id'));
        $destIds = (clone $dest)->select('id');
        $reviews = DestinationReview::whereNull('moderation_reason')->whereIn('destination_id', Destination::published()->when($region, fn ($q) => $q->where('region_id', $region))->select('id'));

        $reports = DB::table('content_reports')->join('moderation_cases', 'moderation_cases.id', '=', 'content_reports.case_id');
        $actions = DB::table('partner_events')->whereBetween('created_at', $period)->where(fn ($q) => $q->where('action', 'like', 'kasus_%')->orWhereIn('action', ['organizations.restrict', 'organizations.restore', 'destinations.restrict', 'destinations.restore', 'assets.restrict', 'assets.restore', 'entries.restrict', 'entries.restore']));

        return ['destination_count' => (clone $dest)->count(), 'product_count' => (clone $entries)->where('kind', 'product')->count(), 'destination_regions' => $this->groups(clone $dest, 'region_id'), 'report_states' => $this->groups($reports, 'moderation_cases.status'), 'moderation_actions' => $this->groups($actions, 'action'), 'period' => ['from' => $period[0], 'until' => $period[1]], 'users' => DB::table('users')->count(), 'new_users' => DB::table('users')->whereBetween('created_at', $period)->count(), 'account_status' => $this->groups(DB::table('users'), 'is_active'),
            'roles' => $this->groups(DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->whereIn('status', ['ACTIVE', 'APPROVED']), 'roles.code'), 'organization_regions' => $this->groups(clone $org, 'region_id'), 'destination_categories' => $this->groups(clone $dest, 'category_id'), 'hidden_destinations' => (clone $dest)->whereNotNull('moderation_reason')->count(), 'hidden_entries' => (clone $entries)->whereNotNull('moderation_reason')->count(), 'profiles' => (clone $entries)->where('kind', 'profile')->count(),
            'organizations' => $this->groups(clone $org, 'type'), 'organization_status' => $this->groups(clone $org, 'verification_status'), 'destinations' => $this->groups(clone $dest, 'publication_status'), 'operations' => $this->groups(clone $dest, 'operation_status'),
            'products' => $this->groups((clone $entries)->where('kind', 'product'), 'state'), 'media' => $this->groups(DB::table('media_assets')->whereNull('deleted_at')->whereIn('organization_id', (clone $org)->select('id')), 'status'),
            'ratings' => $this->groups($reviews, 'rating'), 'favorites' => DB::table('favorites')->whereIn('destination_id', $destIds)->count(), 'itineraries' => DB::table('itineraries')->count(),
            'tickets' => $this->groups(DB::table('support_tickets'), 'status'), 'cases' => $this->groups(DB::table('moderation_cases'), 'status'), 'reports' => DB::table('content_reports')->count(),
            'editorial' => $this->groups(DB::table('editorial_entries')->where('state', 'published')->whereNull('moderation_reason'), 'kind'), 'editorial_views' => DB::table('editorial_views')->whereBetween('created_at', $period)->count(),
            'destination_activity' => $this->activity(DB::table('destination_activity')->whereIn('destination_id', $destIds), 'destination_id', $period), 'business_activity' => $this->activity(DB::table('business_activity')->whereIn('business_entry_id', (clone $entries)->select('id')), 'business_entry_id', $period)];
    }
}

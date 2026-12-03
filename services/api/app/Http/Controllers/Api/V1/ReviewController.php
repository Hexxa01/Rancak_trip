<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Destination;
use App\Models\DestinationReview;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController
{
    public function index(int $destination)
    {
        Destination::published()->findOrFail($destination);

        return DestinationReview::where('destination_id', $destination)
            ->addSelect(['destination_reviews.*', 'profile_name' => User::select('name')->whereColumn('users.id', 'destination_reviews.user_id')->limit(1)])
            ->whereNull('moderation_reason')->orderByDesc('id')->paginate(20)->through(function ($review) {
                $name = trim((string) $review->profile_name);
                $display = $name !== '' && ! preg_match('/[@\d:\/]/u', $name) ? $name : 'Wisatawan';

                return $review->only(['id', 'destination_id', 'rating', 'body', 'edited_at', 'created_at', 'updated_at']) + ['author_name' => $display];
            });
    }

    public function own(Request $request)
    {
        return DestinationReview::where('user_id', $request->user()->id)->orderByDesc('id')->paginate(20);
    }

    public function ownAt(Request $request, int $destination)
    {
        return ['data' => DestinationReview::where(['user_id' => $request->user()->id, 'destination_id' => $destination])->first()];
    }

    public function save(Request $request, int $destination)
    {
        $input = $request->validate(['rating' => 'required|integer|between:1,5', 'body' => 'required|string|max:2000', 'user_id' => 'prohibited', 'moderation_reason' => 'prohibited']);

        return DB::transaction(function () use ($request, $destination, $input) {
            $place = Destination::published()->lockForUpdate()->findOrFail($destination);
            $user = $request->user()->id;
            $organization = $place->organization()->lockForUpdate()->firstOrFail();
            $affiliated = $organization->founder_id == $user || DB::table('organization_members')->where(['user_id' => $user, 'organization_id' => $organization->id, 'active' => true])->exists();
            abort_if($affiliated, 403, 'Pengelola tidak dapat mengulas destinasi organisasinya.');
            $review = DestinationReview::withTrashed()->where(['user_id' => $user, 'destination_id' => $destination])->lockForUpdate()->first();
            abort_if($review?->moderation_reason !== null, 403);
            $creating = ! $review || $review->trashed();
            $review ??= new DestinationReview;
            $review->user_id = $user;
            $review->destination_id = $destination;
            $review->deleted_at = null;
            $review->fill($input);
            if (! $creating && $review->isDirty()) {
                $review->edited_at = now();
            }
            $review->save();

            return response()->json(['data' => $review], $creating ? 201 : 200);
        });
    }

    public function remove(Request $request, int $destination)
    {
        DB::transaction(function () use ($request, $destination) {
            $review = DestinationReview::where(['destination_id' => $destination, 'user_id' => $request->user()->id])->lockForUpdate()->firstOrFail();
            abort_if($review->moderation_reason !== null, 403);
            $review->delete();
        });

        return response()->noContent();
    }
}

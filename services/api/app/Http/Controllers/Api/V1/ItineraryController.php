<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Destination;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ItineraryController
{
    public function index(Request $request)
    {
        return $this->owned($request)->orderByDesc('id')->paginate(20, ['id', 'name', 'start_date', 'end_date', 'version']);
    }

    public function store(Request $request)
    {
        $input = $this->validatePlan($request, false);

        return DB::transaction(function () use ($request, $input) {
            $id = DB::table('itineraries')->insertGetId($this->header($input) + ['user_id' => $request->user()->id, 'created_at' => now()]);
            $this->saveDays($id, $input);
            $plan = $this->owned($request)->find($id);

            return response()->json(['data' => $this->detail($plan)], 201);
        });
    }

    public function show(Request $request, int $itinerary)
    {
        return DB::transaction(function () use ($request, $itinerary) {
            $plan = $this->owned($request)->where('id', $itinerary)->sharedLock()->first();
            abort_unless($plan, 404);

            return ['data' => $this->detail($plan)];
        });
    }

    public function update(Request $request, int $itinerary)
    {
        abort_unless($this->owned($request)->where('id', $itinerary)->exists(), 404);
        $input = $this->validatePlan($request, true);

        return DB::transaction(function () use ($request, $itinerary, $input) {
            $query = $this->owned($request)->where('id', $itinerary);
            $previous = (clone $query)->lockForUpdate()->first();
            abort_unless($previous, 404);
            abort_if($previous->version !== (int) $input['version'], 409);
            $existing = DB::table('itinerary_stops')->whereIn('itinerary_day_id', DB::table('itinerary_days')
                ->where('itinerary_id', $itinerary)->select('id'))->get()->keyBy('id');
            $query->update($this->header($input) + ['version' => $previous->version + 1]);
            $this->saveDays($itinerary, $input, $existing);
            $plan = $query->first();

            return ['data' => $this->detail($plan)];
        });
    }

    public function destroy(Request $request, int $itinerary)
    {
        abort_unless($this->owned($request)->where('id', $itinerary)->delete() === 1, 404);

        return response()->noContent();
    }

    private function owned(Request $request)
    {
        return DB::table('itineraries')->where('user_id', $request->user()->id);
    }

    private function validatePlan(Request $request, bool $update): array
    {
        $input = $request->validate([
            'version' => $update ? 'required|integer|min:1' : 'prohibited',
            'name' => 'required|string|max:120',
            'start_date' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:2100-12-31',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date|before_or_equal:2100-12-31',
            'notes' => 'nullable|string|max:4000',
            'days' => 'sometimes|array|list|max:31',
            'days.*' => 'required|array:date,stops',
            'days.*.date' => 'required|date_format:Y-m-d|after_or_equal:start_date|before_or_equal:end_date|distinct',
            'days.*.stops' => 'present|array|list|max:24',
            'days.*.stops.*' => 'required|array:id,destination_id,visit_time,duration_minutes,notes',
            'days.*.stops.*.id' => $update ? 'sometimes|integer|min:1|distinct' : 'prohibited',
            'days.*.stops.*.destination_id' => 'required_without:days.*.stops.*.id|nullable|integer|min:1',
            'days.*.stops.*.visit_time' => 'nullable|date_format:H:i',
            'days.*.stops.*.duration_minutes' => 'nullable|integer|min:1|max:1440',
            'days.*.stops.*.notes' => 'nullable|string|max:1000',
        ]);
        $start = CarbonImmutable::parse($input['start_date'], 'Asia/Jakarta');
        $end = CarbonImmutable::parse($input['end_date'], 'Asia/Jakarta');
        if ($start->diffInDays($end) > 30) {
            throw ValidationException::withMessages(['end_date' => 'Perjalanan maksimal 31 hari.']);
        }
        foreach ($input['days'] ?? [] as $dayIndex => $day) {
            foreach ($day['stops'] as $stopIndex => $stop) {
                if (isset($stop['visit_time'], $stop['duration_minutes']) && $this->minute($stop['visit_time']) + $stop['duration_minutes'] > 1440) {
                    throw ValidationException::withMessages(["days.$dayIndex.stops.$stopIndex.duration_minutes" => 'Waktu kunjungan melewati tengah malam.']);
                }
            }
        }

        return $input;
    }

    private function header(array $input): array
    {
        return [
            'name' => $input['name'], 'start_date' => $input['start_date'], 'end_date' => $input['end_date'],
            'notes' => $input['notes'] ?? null, 'updated_at' => now(),
        ];
    }

    private function saveDays(int $itinerary, array $input, $existing = null): void
    {
        $days = collect($input['days'] ?? [])->keyBy('date');
        $incoming = $days->flatMap(fn ($day) => $day['stops']);
        $destinations = Destination::published()->whereIn('id', $incoming->whereNull('id')->pluck('destination_id')->filter()->unique())
            ->orderBy('id')->sharedLock()->get(['id', 'name', 'indicative_price_idr'])->keyBy('id');
        $savedStops = [];
        $retainedDays = [];
        $end = CarbonImmutable::parse($input['end_date'], 'Asia/Jakarta');

        for ($date = CarbonImmutable::parse($input['start_date'], 'Asia/Jakarta'); $date <= $end; $date = $date->addDay()) {
            $key = $date->toDateString();
            $day = ['itinerary_id' => $itinerary, 'date' => $key];
            DB::table('itinerary_days')->insertOrIgnore($day);
            $dayId = DB::table('itinerary_days')->where($day)->value('id');
            $retainedDays[] = $dayId;
            foreach ($days[$key]['stops'] ?? [] as $position => $stop) {
                $old = isset($stop['id']) ? $existing?->get($stop['id']) : null;
                $destination = isset($stop['id']) ? null : $destinations->get($stop['destination_id']);
                if ((! $old && ! $destination) || ($old && isset($stop['destination_id']) && (int) $stop['destination_id'] !== $old->destination_id)) {
                    throw ValidationException::withMessages(['days' => 'Salah satu persinggahan atau destinasi tidak tersedia.']);
                }
                $fields = [
                    'itinerary_day_id' => $dayId, 'destination_id' => $old ? $old->destination_id : $destination->id,
                    'destination_name' => $old ? $old->destination_name : $destination->name,
                    'price_idr' => $old ? $old->price_idr : $destination->indicative_price_idr,
                    'position' => $position, 'visit_time' => $stop['visit_time'] ?? null,
                    'duration_minutes' => $stop['duration_minutes'] ?? null, 'notes' => $stop['notes'] ?? null,
                ];
                if ($old) {
                    DB::table('itinerary_stops')->where('id', $old->id)->update($fields);
                    $savedStops[] = $old->id;
                } else {
                    $savedStops[] = DB::table('itinerary_stops')->insertGetId($fields);
                }
            }
        }
        DB::table('itinerary_stops')->whereIn('itinerary_day_id', DB::table('itinerary_days')->where('itinerary_id', $itinerary)->select('id'))->whereNotIn('id', $savedStops)->delete();
        DB::table('itinerary_days')->where('itinerary_id', $itinerary)->whereNotIn('id', $retainedDays)->delete();
    }

    private function detail(object $plan): array
    {
        $days = DB::table('itinerary_days')->where('itinerary_id', $plan->id)->orderBy('date')->get(['id', 'date']);
        $stops = DB::table('itinerary_stops as stop')->leftJoinSub(Destination::published()->select('id', 'operation_status'), 'destination', 'stop.destination_id', '=', 'destination.id')
            ->leftJoin('destinations as stored', 'stored.id', '=', 'stop.destination_id')->leftJoin('organizations as owner', 'stored.organization_id', '=', 'owner.id')
            ->whereIn('itinerary_day_id', $days->pluck('id'))->orderBy('position')->orderBy('stop.id')
            ->get(['stop.*', 'destination.id as published_id', 'destination.operation_status', 'stored.publication_status', 'stored.moderation_reason', 'owner.verification_status']);
        foreach ($stops as $stop) {
            if ($stop->published_id === null && ($stop->publication_status !== 'ARCHIVED' || $stop->moderation_reason !== null || ! in_array($stop->verification_status, ['ACTIVE', 'APPROVED'], true))) {
                $stop->destination_name = 'Destinasi tidak tersedia';
                $stop->price_idr = null;
            }
        }
        $warnings = [];
        $byDay = $stops->groupBy('itinerary_day_id');
        foreach ($days as $day) {
            $day->stops = $byDay->get($day->id, collect())->map(function ($row) {
                return [
                    'id' => $row->id, 'destination_id' => $row->published_id, 'destination_name' => $row->destination_name,
                    'operation_status' => $row->operation_status, 'available' => $row->published_id !== null, 'price_idr' => $row->price_idr,
                    'visit_time' => $row->visit_time ? substr($row->visit_time, 0, 5) : null,
                    'duration_minutes' => $row->duration_minutes, 'notes' => $row->notes,
                ];
            })->values();
            $scheduled = $day->stops->filter(fn ($stop) => $stop['visit_time'] && $stop['duration_minutes'])->sortBy('visit_time');
            $latest = 0;
            foreach ($scheduled as $stop) {
                $current = $this->minute($stop['visit_time']);
                if ($current < $latest) {
                    $warnings[$day->date] = 'Ada waktu kunjungan yang tumpang tindih.';
                }
                $latest = max($latest, $current + $stop['duration_minutes']);
            }
        }

        $alerts = array_map(fn ($day, $message) => ['date' => $day, 'message' => $message], array_keys($warnings), array_values($warnings));
        foreach ($days as $day) {
            foreach ($day->stops as $stop) {
                if ($stop['operation_status'] && $stop['operation_status'] !== 'OPEN') {
                    $alerts[] = ['date' => $day->date, 'message' => $stop['destination_name'].' sedang tutup.'];
                }
            }
        }

        return [
            'id' => $plan->id, 'name' => $plan->name, 'start_date' => $plan->start_date, 'end_date' => $plan->end_date,
            'notes' => $plan->notes, 'version' => $plan->version, 'days' => $days, 'timezone' => 'Asia/Jakarta',
            'warnings' => $alerts,
            'known_cost_idr' => $stops->whereNotNull('price_idr')->isEmpty() ? null : $stops->sum('price_idr'),
            'unknown_price_count' => $stops->whereNull('price_idr')->count(),
        ];
    }

    private function minute(string $time): int
    {
        return ((int) substr($time, 0, 2)) * 60 + (int) substr($time, 3, 2);
    }
}

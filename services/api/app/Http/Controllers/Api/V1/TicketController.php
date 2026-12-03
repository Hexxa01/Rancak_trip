<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\EcosystemEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketController
{
    private function tickets(Request $r)
    {
        $q = DB::table('support_tickets');
        if (! $r->is('*/administration/*')) {
            $q->where('user_id', $r->user()->id);
        }

        return $q;
    }

    public function index(Request $r)
    {
        $v = $r->validate(['category' => 'sometimes|string|max:50', 'status' => 'sometimes|in:open,in_progress,awaiting_user,resolved,closed']);

        return $this->tickets($r)->where($v)->orderByDesc('id')->paginate(20);
    }

    public function create(Request $r)
    {
        $v = $r->validate(['category' => 'required|in:akun,login,peran,destinasi,umkm,media,informasi,moderasi,teknis,saran,lainnya', 'subject' => 'required|string|max:160', 'description' => 'required|string|max:4000']);

        return DB::transaction(function () use ($r, $v) {
            $id = DB::table('support_tickets')->insertGetId($v + ['user_id' => $r->user()->id, 'number' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
            EcosystemEvents::record($r, 'pengaduan_baru', 'ticket', $id, [], EcosystemEvents::admins(), 'SUPER_ADMIN');

            return response()->json(['data' => $this->tickets($r)->find($id)], 201);
        });
    }

    public function show(Request $r, int $id)
    {
        $ticket = $this->tickets($r)->find($id);
        abort_unless($ticket, 404);
        $updates = DB::table('ticket_updates')->where('ticket_id', $id);
        if (! $r->is('*/administration/*')) {
            $updates->where('internal', false);
        }

        return ['data' => $ticket, 'updates' => $updates->orderBy('id')->get(['id', 'status', 'message', 'created_at'])];
    }

    public function update(Request $r, int $id)
    {
        $admin = $r->is('*/administration/*');
        $v = $r->validate(['message' => 'required|string|max:4000', 'status' => 'required|in:open,in_progress,awaiting_user,resolved,closed', 'internal' => $admin ? 'sometimes|boolean' : 'prohibited']);

        return DB::transaction(function () use ($r, $id, $v, $admin) {
            $ticket = $this->tickets($r)->lockForUpdate()->find($id);
            abort_unless($ticket, 404);
            $next = $v['status'];
            $internal = $v['internal'] ?? false;
            $allowed = $admin ? ['open' => ['in_progress'], 'in_progress' => ['awaiting_user', 'resolved'], 'awaiting_user' => ['in_progress', 'resolved'], 'resolved' => ['closed', 'in_progress'], 'closed' => []] : ['awaiting_user' => ['in_progress'], 'resolved' => ['open', 'closed']];
            abort_unless($internal ? $next === $ticket->status : in_array($next, $allowed[$ticket->status] ?? [], true), 409);
            DB::table('ticket_updates')->insert(['ticket_id' => $id, 'actor_id' => $r->user()->id, 'message' => $v['message'], 'status' => $next, 'internal' => $internal]);
            DB::table('support_tickets')->where('id', $id)->update(['status' => $next, 'updated_at' => now(), 'resolved_at' => $next === 'resolved' ? now() : ($next === 'closed' ? $ticket->resolved_at : null), 'closed_at' => $next === 'closed' ? now() : null]);
            $recipients = $internal ? [] : ($admin ? [$ticket->user_id] : EcosystemEvents::admins());
            EcosystemEvents::record($r, 'pengaduan_diperbarui', 'ticket', $id, ['status' => $next], $recipients, $admin ? null : 'SUPER_ADMIN');

            return $this->show($r, $id);
        });
    }
}

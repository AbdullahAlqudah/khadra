<?php

namespace App\Modules\CRM\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class SupportWorkflowService
{
    public const STATUSES = ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'];
    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];
    private const CUSTOMER_TYPE = 'khadra.support.customer';
    private const STAFF_TYPE = 'khadra.support.staff';

    private function notifications(int $user, bool $staff)
    {
        return DB::table('notifications')
            ->where('notifiable_type', (new User())->getMorphClass())
            ->where('notifiable_id', $user)
            ->where('type', $staff ? self::STAFF_TYPE : self::CUSTOMER_TYPE);
    }

    public function notify(int $recipient, object $ticket, string $event, bool $staff = false, ?string $status = null): void
    {
        // The existing Laravel notifications table is used; no external provider
        // or arbitrary payload is accepted. Internal notes never enter this inbox.
        if ($staff) {
            $user = User::query()->find($recipient);
            if (!$user || !$user->isActive() || !$user->hasRole('super_admin') || $recipient === (int) $ticket->user_id) {
                return;
            }
        }
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => $staff ? self::STAFF_TYPE : self::CUSTOMER_TYPE,
            'notifiable_type' => (new User())->getMorphClass(),
            'notifiable_id' => $recipient,
            'data' => json_encode([
                'event' => $event, 'ticket' => $ticket->public_id,
                'status' => $status ?? $ticket->status,
            ], JSON_THROW_ON_ERROR),
            'read_at' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function inbox(int $user, bool $staff, array $input): array
    {
        $data = Validator::make($input, [
            'unread' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ])->validate();
        $query = $this->notifications($user, $staff);
        $count = (clone $query)->whereNull('read_at')->count();
        $page = $query->when($data['unread'] ?? false, fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(20, ['id','data','read_at','created_at'])
            ->through(static function ($row) {
                $payload = json_decode($row->data, true);
                return [
                    'id' => $row->id, 'event' => $payload['event'] ?? 'unknown',
                    'ticket' => $payload['ticket'] ?? null, 'status' => $payload['status'] ?? null,
                    'read_at' => $row->read_at, 'created_at' => $row->created_at,
                ];
            });
        return ['notifications' => $page, 'unread_count' => $count];
    }

    public function markRead(int $user, bool $staff, string $id): void
    {
        DB::transaction(function () use ($user, $staff, $id) {
            $query = $this->notifications($user, $staff)->where('id', $id);
            $row = (clone $query)->lockForUpdate()->first(['id', 'read_at']);
            abort_unless($row, 404);
            if ($row->read_at === null) $query->update(['read_at' => now(), 'updated_at' => now()]);
        }, 3);
    }

    public function markAllRead(int $user, bool $staff): int
    {
        return $this->notifications($user, $staff)->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
    }

    public function revision(object $ticket): string
    {
        return hash('sha256', json_encode([
            (string) $ticket->public_id, (string) $ticket->status,
            (string) $ticket->priority, $ticket->assigned_to === null ? null : (int) $ticket->assigned_to,
        ], JSON_THROW_ON_ERROR));
    }

    private function state(object $ticket): array
    {
        return ['status' => $ticket->status, 'priority' => $ticket->priority,
            'assigned_to' => $ticket->assigned_to === null ? null : (int) $ticket->assigned_to,
            'revision' => $this->revision($ticket)];
    }

    public function audit(object $ticket, int $actor, string $action, array $before, array $after, array $metadata = [], ?string $requestKey = null): void
    {
        DB::table('audit_logs')->insert([
            'public_id' => (string) Str::ulid(), 'actor_user_id' => $actor,
            'module' => 'customer_care', 'action' => $action,
            'subject_type' => 'support_ticket', 'subject_id' => $ticket->id,
            'old_values' => json_encode($before, JSON_THROW_ON_ERROR),
            'new_values' => json_encode($after, JSON_THROW_ON_ERROR),
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'request_id' => $requestKey, 'created_at' => now(),
        ]);
    }

    public function replyReplay(object $ticket, int $actor, string $requestKey, string $digest): bool
    {
        $previous = DB::table('audit_logs')->where('module', 'customer_care')
            ->where('action', 'ticket_reply')->where('subject_type', 'support_ticket')
            ->where('subject_id', $ticket->id)->where('actor_user_id', $actor)
            ->where('request_id', $requestKey)->lockForUpdate()->first(['metadata']);
        if (!$previous) return false;
        $metadata = json_decode($previous->metadata, true, 512, JSON_THROW_ON_ERROR);
        abort_unless(is_string($metadata['digest'] ?? null) && hash_equals($metadata['digest'], $digest), 409, 'Reply request key conflict.');
        return true;
    }

    public function recordReply(object $before, object $after, int $actor, bool $admin, bool $internal, int $messageId, string $key, string $digest): void
    {
        $this->audit($before, $actor, 'ticket_reply', $this->state($before), $this->state($after), [
            'message_id' => $messageId, 'internal' => $internal, 'digest' => $digest,
        ], $key);
        if ($admin && !$internal && (int) $before->user_id !== $actor) {
            $this->notify((int) $before->user_id, $after, 'staff_replied');
        } elseif (!$admin && $before->assigned_to !== null && (int) $before->assigned_to !== $actor) {
            $this->notify((int) $before->assigned_to, $after, 'customer_replied', true);
        }
    }

    public function recordTransition(object $before, object $after, int $actor, ?string $notes): void
    {
        $this->audit($before, $actor, 'ticket_status_changed', $this->state($before), $this->state($after), ['notes' => $notes]);
        if ((int) $before->user_id !== $actor) $this->notify((int) $before->user_id, $after, 'status_changed');
    }

    public function triage(string $publicId, int $actor, array $input): object
    {
        $data = Validator::make($input, [
            'revision' => ['required','string','regex:/^[a-f0-9]{64}$/D'],
            'action' => ['required','in:priority,claim,release'],
            'priority' => ['required_if:action,priority','nullable','in:low,normal,high,urgent'],
            'reason' => ['required','string','max:500'],
        ])->validate();
        return DB::transaction(function () use ($publicId, $actor, $data) {
            $ticket = DB::table('support_tickets')->where('public_id', $publicId)->lockForUpdate()->first();
            abort_unless($ticket, 404);
            abort_unless(hash_equals($this->revision($ticket), $data['revision']), 409, 'Ticket changed. Refresh before updating.');
            abort_if($ticket->status === 'closed', 422, 'Ticket is closed.');
            $changes = [];
            if ($data['action'] === 'priority') {
                if ($ticket->priority !== $data['priority']) $changes['priority'] = $data['priority'];
            } elseif ($data['action'] === 'claim') {
                abort_if($ticket->assigned_to !== null && (int) $ticket->assigned_to !== $actor, 409, 'Ticket already assigned.');
                if ($ticket->assigned_to === null) $changes['assigned_to'] = $actor;
            } else {
                abort_unless($ticket->assigned_to !== null && (int) $ticket->assigned_to === $actor, 409, 'Only the assigned administrator can release this ticket.');
                $changes['assigned_to'] = null;
            }
            if ($changes !== []) {
                DB::table('support_tickets')->where('id', $ticket->id)->update([...$changes, 'updated_at' => now()]);
                $after = DB::table('support_tickets')->where('id', $ticket->id)->lockForUpdate()->first();
                $this->audit($ticket, $actor, 'ticket_triage', $this->state($ticket), $this->state($after), ['reason' => $data['reason'], 'action' => $data['action']]);
                $ticket = $after;
            }
            $ticket->revision = $this->revision($ticket);
            return $ticket;
        }, 3);
    }

    public function tickets(int $actor, bool $admin, array $input)
    {
        $data = Validator::make($input, [
            'status' => ['nullable', 'in:open,in_progress,waiting_customer,resolved,closed'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'category' => ['nullable', 'in:technical,order,payment,service,complaint,other'],
            'search' => ['nullable', 'string', 'max:100'],
            'assignment' => ['nullable', 'in:mine,unassigned'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ])->validate();
        $query = DB::table('support_tickets')->when(!$admin, fn ($q) => $q->where('user_id', $actor));
        foreach (['status','priority','category'] as $column) {
            if (!empty($data[$column])) $query->where($column, $data[$column]);
        }
        if (!empty($data['search'])) {
            $query->where(fn ($q) => $q->where('subject', 'like', '%'.$data['search'].'%')->orWhere('public_id', $data['search']));
        }
        if ($admin && ($data['assignment'] ?? null) === 'mine') $query->where('assigned_to', $actor);
        if ($admin && ($data['assignment'] ?? null) === 'unassigned') $query->whereNull('assigned_to');
        return $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(25)
            ->through(function ($ticket) use ($admin) {
                if ($admin) $ticket->revision = $this->revision($ticket);
                else unset($ticket->assigned_to, $ticket->request_key);
                return $ticket;
            });
    }

    public function summary(int $actor): array
    {
        $query = DB::table('support_tickets');
        $active = (clone $query)->whereIn('status', ['open','in_progress','waiting_customer']);
        $statuses = (clone $query)->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total','status');
        return [
            'open' => (int) ($statuses['open'] ?? 0),
            'in_progress' => (int) ($statuses['in_progress'] ?? 0),
            'waiting_customer' => (int) ($statuses['waiting_customer'] ?? 0),
            'resolved' => (int) ($statuses['resolved'] ?? 0),
            'unassigned' => (clone $active)->whereNull('assigned_to')->count(),
            'mine' => (clone $active)->where('assigned_to', $actor)->count(),
            'urgent' => (clone $active)->where('priority', 'urgent')->count(),
        ];
    }
}

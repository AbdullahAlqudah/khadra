<?php

namespace App\Modules\CRM\Services;

use App\Modules\Quality\Services\WorkflowRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CustomerCareService
{
    public function createTicket(int $user, array $input): object
    {
        $data = Validator::make($input, [
            'category' => 'required|in:technical,order,payment,service,complaint,other',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
            'request_key' => 'required|uuid',
        ])->validate();

        return DB::transaction(function () use ($user, $data) {
            DB::table('users')->where('id', $user)
                ->lockForUpdate()->first();

            $existing = DB::table('support_tickets')
                ->where('user_id', $user)
                ->where('request_key', $data['request_key'])->first();

            if ($existing) {
                $first = DB::table('support_ticket_messages')
                    ->where('support_ticket_id', $existing->id)
                    ->orderBy('id')->first();

                abort_unless(
                    $existing->subject === $data['subject'] &&
                    $existing->category === $data['category'] &&
                    $first?->message === $data['message'],
                    422,
                    'Request key conflict.'
                );

                return $existing;
            }

            $id = DB::table('support_tickets')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'user_id' => $user,
                'category' => $data['category'],
                'subject' => $data['subject'],
                'request_key' => $data['request_key'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('support_ticket_messages')->insert([
                'support_ticket_id' => $id,
                'sender_user_id' => $user,
                'message' => $data['message'],
                'is_internal' => false,
                'created_at' => now(),
            ]);

            return DB::table('support_tickets')->find($id);
        }, 3);
    }

    public function ticket(string $publicId, ?int $user = null): array
    {
        $ticket = DB::table('support_tickets')
            ->where('public_id', $publicId)
            ->when($user !== null, fn ($q) => $q->where('user_id', $user))
            ->first();

        abort_unless($ticket, 404);

        return [
            'ticket' => $ticket,
            'messages' => DB::table('support_ticket_messages')
                ->where('support_ticket_id', $ticket->id)
                ->when($user !== null, fn ($q) => $q->where('is_internal', false))
                ->orderByDesc('id')->paginate(50),
        ];
    }

    public function reply(
        string $publicId,
        int $actor,
        array $input,
        bool $admin = false
    ): void {
        $data = Validator::make($input, [
            'message' => 'required|string|max:5000',
            'is_internal' => 'sometimes|boolean',
        ])->validate();

        DB::transaction(function () use ($publicId, $actor, $data, $admin) {
            $ticket = DB::table('support_tickets')
                ->where('public_id', $publicId)
                ->when(!$admin, fn ($q) => $q->where('user_id', $actor))
                ->lockForUpdate()->first();

            abort_unless($ticket, 404);

            abort_if($ticket->status === 'closed', 422, 'Ticket is closed.');

            DB::table('support_ticket_messages')->insert([
                'support_ticket_id' => $ticket->id,
                'sender_user_id' => $actor,
                'message' => $data['message'],
                'is_internal' => $admin && ($data['is_internal'] ?? false),
                'created_at' => now(),
            ]);

            DB::table('support_tickets')->where('id', $ticket->id)->update([
                'status' => !$admin && in_array(
                    $ticket->status, ['waiting_customer', 'resolved'], true
                ) ? 'in_progress' : $ticket->status,
                'updated_at' => now(),
            ]);
        }, 3);
    }

    public function interaction(int $actor, array $input): object
    {
        $data = Validator::make($input, [
            'customer_id' => 'required|integer|exists:customers,id',
            'channel' => 'required|in:phone,email,meeting,chat,other',
            'subject' => 'required|string|max:200',
            'notes' => 'required|string|max:5000',
            'follow_up_at' => 'nullable|date',
        ])->validate();

        $id = DB::table('crm_interactions')->insertGetId([
            ...$data,
            'public_id' => (string) Str::ulid(),
            'actor_user_id' => $actor,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('crm_interactions')->find($id);
    }

    public function feedback(int $user, array $input): object
    {
        $data = Validator::make($input, [
            'order' => 'required|ulid',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:3000',
        ])->validate();

        return DB::transaction(function () use ($user, $data) {
            $order = DB::table('marketplace_orders as o')
                ->join('customers as c', 'c.id', '=', 'o.customer_id')
                ->where('o.public_id', $data['order'])
                ->where('c.user_id', $user)
                ->whereNull('c.organization_id')
                ->where('o.status', 'paid')
                ->select('o.*')
                ->lockForUpdate()->first();

            abort_unless($order, 404);

            $shipments = DB::table('marketplace_shipments')
                ->where('marketplace_order_id', $order->id);

            abort_unless(
                (clone $shipments)->exists() &&
                !(clone $shipments)->whereNull('delivered_at')->exists(),
                422,
                'Complete delivery is required.'
            );

            abort_if(
                DB::table('customer_feedback')
                    ->where('user_id', $user)
                    ->where('marketplace_order_id', $order->id)->exists(),
                422,
                'Feedback already submitted.'
            );

            $id = DB::table('customer_feedback')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'user_id' => $user,
                'marketplace_order_id' => $order->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('customer_feedback')->find($id);
        }, 3);
    }

    public function transition(
        string $resource,
        string $publicId,
        int $actor,
        array $input
    ): object {
        $data = Validator::make($input, [
            'status' => 'required|string|max:30',
            'notes' => 'nullable|string|max:5000',
        ])->validate();

        $table = match ($resource) {
            'tickets' => 'support_tickets',
            'interactions' => 'crm_interactions',
            'feedback' => 'customer_feedback',
            default => abort(404),
        };

        return DB::transaction(function () use (
            $resource, $table, $publicId, $actor, $data
        ) {
            $record = DB::table($table)
                ->where('public_id', $publicId)
                ->lockForUpdate()->first();

            abort_unless($record, 404);

            abort_unless(
                WorkflowRules::allows($resource, $record->status, $data['status']),
                422,
                'Invalid transition.'
            );

            $changes = [
                'status' => $data['status'],
                'updated_at' => now(),
            ];

            if ($resource === 'tickets') {
                $changes['assigned_to'] = $actor;
                $changes['closed_at'] = $data['status'] === 'closed'
                    ? now() : null;
            }

            if ($resource === 'interactions') {
                $changes['completed_at'] = now();
            }

            if ($resource === 'feedback') {
                abort_unless(filled($data['notes'] ?? null), 422);

                $changes['moderated_by'] = $actor;
                $changes['moderation_note'] = $data['notes'];
            }

            DB::table($table)->where('id', $record->id)->update($changes);

            return DB::table($table)->find($record->id);
        }, 3);
    }
}
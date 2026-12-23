<?php

namespace Tests\Feature;

use App\Modules\CRM\Services\CustomerCareService;
use App\Modules\CRM\Services\SupportWorkflowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

final class SupportWorkflowTest extends TestCase
{
    use DatabaseTransactions, CreatesBusinessTestData;

    private function createCase(int $user, ?string $key = null): object
    {
        return app(CustomerCareService::class)->createTicket($user, [
            'category' => 'order', 'subject' => 'Support test '.Str::ulid(),
            'message' => 'Order question', 'request_key' => $key ?? (string) Str::uuid(),
        ]);
    }

    private function adminUser()
    {
        $user = $this->createTestUser();
        $user->assignRole(Role::findOrCreate('super_admin', 'web'));
        return $user;
    }

    private function assertStatusException(int $status, callable $fn): void
    {
        try {
            $fn();
            $this->fail('Expected HTTP '.$status);
        } catch (HttpExceptionInterface $e) {
            $this->assertSame($status, $e->getStatusCode());
        }
    }

    private function replyData(string $message, bool $internal = false, ?string $key = null): array
    {
        return ['message' => $message, 'is_internal' => $internal, 'request_key' => $key ?? (string) Str::uuid()];
    }

    public function test_creation_replay_notifies_once_and_notification_is_private(): void
    {
        $user = $this->createTestUser();
        $other = $this->createTestUser();
        $care = app(CustomerCareService::class);
        $workflow = app(SupportWorkflowService::class);
        $data = ['category'=>'service','subject'=>'Test inquiry','message'=>'Please help','request_key'=>(string) Str::uuid()];
        $ticket = $care->createTicket($user->id, $data);
        $this->assertSame($ticket->id, $care->createTicket($user->id, $data)->id);
        $this->assertSame(1, DB::table('support_ticket_messages')->where('support_ticket_id', $ticket->id)->count());
        $inbox = $workflow->inbox($user->id, false, []);
        $this->assertSame(1, $inbox['unread_count']);
        $notice = $inbox['notifications']->items()[0];
        $this->assertSame('ticket_created', $notice['event']);
        $this->assertSame($ticket->public_id, $notice['ticket']);
        $this->assertArrayNotHasKey('message', $notice);
        $this->assertSame(0, $workflow->inbox($other->id, false, [])['unread_count']);
        $this->assertStatusException(404, fn () => $workflow->markRead($other->id, false, $notice['id']));
        $this->assertStatusException(404, fn () => $workflow->markRead($user->id, true, $notice['id']));
        $workflow->markRead($user->id, false, $notice['id']);
        $workflow->markRead($user->id, false, $notice['id']);
        $this->assertSame(0, $workflow->inbox($user->id, false, [])['unread_count']);
    }

    public function test_admin_reply_is_idempotent_and_internal_note_never_reaches_customer(): void
    {
        $customer = $this->createTestUser();
        $staff = $this->adminUser();
        $care = app(CustomerCareService::class);
        $workflow = app(SupportWorkflowService::class);
        $ticket = $this->createCase($customer->id);
        $payload = $this->replyData('Public response');
        $care->reply($ticket->public_id, $staff->id, $payload, true);
        $care->reply($ticket->public_id, $staff->id, $payload, true);
        $this->assertStatusException(409, fn () => $care->reply($ticket->public_id, $staff->id, [...$payload, 'message' => 'Different'], true));
        $care->reply($ticket->public_id, $staff->id, $this->replyData('Private discussion', true), true);
        $client = $care->ticket($ticket->public_id, $customer->id);
        $admin = $care->ticket($ticket->public_id);
        $this->assertSame(2, $client['messages']->total());
        $this->assertSame(3, $admin['messages']->total());
        $this->assertSame('support', $client['messages']->items()[0]->sender_kind);
        $this->assertFalse(property_exists($client['messages']->items()[0], 'sender_user_id'));
        $this->assertFalse(property_exists($client['ticket'], 'assigned_to'));
        $this->assertSame(2, $workflow->inbox($customer->id, false, [])['unread_count']);
        $this->assertSame(2, DB::table('audit_logs')->where('module','customer_care')->where('subject_id',$ticket->id)->where('subject_type','support_ticket')->where('action','ticket_reply')->count());
    }

    public function test_customer_cannot_read_or_reply_to_another_ticket_or_write_internal_notes(): void
    {
        $user = $this->createTestUser();
        $other = $this->createTestUser();
        $ticket = $this->createCase($user->id);
        $care = app(CustomerCareService::class);
        $this->assertStatusException(404, fn () => $care->ticket($ticket->public_id, $other->id));
        $this->assertStatusException(404, fn () => $care->reply($ticket->public_id, $other->id, $this->replyData('Not mine')));
        $this->assertStatusException(422, fn () => $care->reply($ticket->public_id, $user->id, $this->replyData('Internal', true)));
        $this->assertSame(1, DB::table('support_ticket_messages')->where('support_ticket_id', $ticket->id)->count());
    }

    public function test_claim_priority_stale_revision_and_release_protection(): void
    {
        $user = $this->createTestUser();
        $staff = $this->adminUser();
        $other = $this->adminUser();
        $workflow = app(SupportWorkflowService::class);
        $ticket = $this->createCase($user->id);
        $revision = $workflow->revision($ticket);
        $claimed = $workflow->triage($ticket->public_id, $staff->id, [
            'revision'=>$revision, 'action'=>'claim','reason'=>'Review assigned case',
        ]);
        $this->assertSame($staff->id, (int) $claimed->assigned_to);
        $this->assertStatusException(409, fn () => $workflow->triage($ticket->public_id, $other->id, ['revision'=>$revision,'action'=>'claim','reason'=>'Stale']));
        $this->assertStatusException(409, fn () => $workflow->triage($ticket->public_id, $other->id, ['revision'=>$claimed->revision,'action'=>'release','reason'=>'Not assigned']));
        $urgent = $workflow->triage($ticket->public_id, $staff->id, [
            'revision'=>$claimed->revision,'action'=>'priority','priority'=>'urgent','reason'=>'Needs review',
        ]);
        $this->assertSame('urgent', $urgent->priority);
        $released = $workflow->triage($ticket->public_id, $staff->id, [
            'revision'=>$urgent->revision,'action'=>'release','reason'=>'Return to queue',
        ]);
        $this->assertNull($released->assigned_to);
        $this->assertSame(3, DB::table('audit_logs')->where('module','customer_care')->where('subject_type','support_ticket')->where('subject_id',$ticket->id)->where('action','ticket_triage')->count());
    }

    public function test_status_audit_customer_reply_reopens_and_notifies_assigned_staff(): void
    {
        $user = $this->createTestUser();
        $staff = $this->adminUser();
        $ticket = $this->createCase($user->id);
        $care = app(CustomerCareService::class);
        $workflow = app(SupportWorkflowService::class);
        $care->transition('tickets', $ticket->public_id, $staff->id, ['status'=>'in_progress','expected_status'=>'open','notes'=>'Internal analysis']);
        $this->assertStatusException(409, fn () => $care->transition('tickets', $ticket->public_id, $staff->id, ['status'=>'resolved','expected_status'=>'open']));
        $care->transition('tickets', $ticket->public_id, $staff->id, ['status'=>'waiting_customer','expected_status'=>'in_progress']);
        $care->reply($ticket->public_id, $user->id, $this->replyData('Additional details'));
        $this->assertDatabaseHas('support_tickets', ['id'=>$ticket->id,'status'=>'in_progress']);
        $notice = $workflow->inbox($staff->id, true, []);
        $this->assertSame(1, $notice['unread_count']);
        $this->assertSame('customer_replied', $notice['notifications']->items()[0]['event']);
        $this->assertSame(0, $workflow->inbox($staff->id, false, [])['unread_count']);
        $this->assertSame(2, DB::table('audit_logs')->where('module','customer_care')->where('subject_id',$ticket->id)->where('action','ticket_status_changed')->count());
    }

    public function test_replayed_message_after_closure_does_not_create_a_new_message(): void
    {
        $user = $this->createTestUser();
        $staff = $this->adminUser();
        $ticket = $this->createCase($user->id);
        $care = app(CustomerCareService::class);
        $payload = $this->replyData('Initial follow-up');
        $care->reply($ticket->public_id, $user->id, $payload);
        $care->transition('tickets', $ticket->public_id, $staff->id, ['status'=>'resolved']);
        $care->transition('tickets', $ticket->public_id, $staff->id, ['status'=>'closed']);
        $care->reply($ticket->public_id, $user->id, $payload);
        $this->assertStatusException(422, fn () => $care->reply($ticket->public_id, $user->id, $this->replyData('New reply')));
        $this->assertSame(2, DB::table('support_ticket_messages')->where('support_ticket_id', $ticket->id)->count());
    }

    public function test_filtered_queue_and_mark_all_are_owner_scoped(): void
    {
        $first = $this->createTestUser();
        $second = $this->createTestUser();
        $staff = $this->adminUser();
        $a = $this->createCase($first->id);
        $b = $this->createCase($second->id);
        $service = app(SupportWorkflowService::class);
        $rows = $service->tickets($first->id, false, ['search'=>$a->public_id]);
        $this->assertSame(1, $rows->total());
        $this->assertSame($a->public_id, $rows->items()[0]->public_id);
        $this->assertSame(0, $service->tickets($first->id, false, ['search'=>$b->public_id])->total());
        $this->assertSame(1, $service->tickets($staff->id, true, ['search'=>$b->public_id,'assignment'=>'unassigned'])->total());
        $this->assertSame(1, $service->markAllRead($first->id, false));
        $this->assertSame(1, $service->inbox($second->id, false, [])['unread_count']);
        $this->assertSame(0, $service->inbox($first->id, false, ['unread'=>true])['notifications']->total());
        $this->assertArrayHasKey('urgent', $service->summary($staff->id));
    }

    public function test_new_routes_have_exact_api_names_methods_and_required_middleware(): void
    {
        $routes = [
            ['customer-care.notifications.index','GET','my-customer-care/notifications',false],
            ['customer-care.notifications.read-all','POST','my-customer-care/notifications/read-all',false],
            ['customer-care.notifications.read','POST','my-customer-care/notifications/{notification}/read',false],
            ['customer-care.staff-notifications.index','GET','admin/customer-care/notifications',true],
            ['customer-care.staff-notifications.read-all','POST','admin/customer-care/notifications/read-all',true],
            ['customer-care.staff-notifications.read','POST','admin/customer-care/notifications/{notification}/read',true],
            ['customer-care.tickets.queue-summary','GET','admin/customer-care/tickets/queue-summary',true],
            ['customer-care.tickets.triage','POST','admin/customer-care/tickets/{record}/triage',true],
        ];
        foreach ($routes as [$name,$method,$uri,$admin]) {
            $route = Route::getRoutes()->getByName('api.v1.'.$name);
            $this->assertNotNull($route, 'Missing route api.v1.'.$name);
            $this->assertSame('api/v1/'.$uri, $route->uri());
            $this->assertContains($method, $route->methods());
            foreach (['stateful.session','auth:web','account.active','session.security','sensitive.no-cache'] as $middleware) {
                $this->assertContains($middleware, $route->gatherMiddleware());
            }
            if ($admin) {
                $this->assertContains('admin.2fa', $route->gatherMiddleware());
                $this->assertContains('role:super_admin', $route->gatherMiddleware());
            }
        }
    }
}

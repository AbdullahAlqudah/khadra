<?php

namespace Tests\Feature;

use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class AgricultureReviewThrottleIsolationTest extends TestCase
{
    private const TOTAL = 'khadra-mega73-agriculture-total:';
    private const WRITE = 'khadra-mega73-agriculture-write:';

    private function quotas(string $name): array
    {
        $route = Route::getRoutes()->getByName('api.v1.admin.'.$name);
        $this->assertNotNull($route, $name);
        $quotas = [];
        foreach ($route->gatherMiddleware() as $entry) {
            if (is_string($entry) && preg_match('/^throttle:(\d+),(\d+)(?:,(.+))?$/D', $entry, $m)) {
                $quotas[] = [(int)$m[1], (int)$m[2], $m[3] ?? ''];
            }
        }
        return $quotas;
    }

    private function requestAs(int $account): Request
    {
        $request = Request::create('/synthetic-agriculture-review', 'POST');
        $user = new GenericUser(['id'=>$account]);
        $request->setUserResolver(static fn () => $user);
        return $request;
    }

    private function limiter(): ThrottleRequests
    {
        return new ThrottleRequests(new RateLimiter(new Repository(new ArrayStore())));
    }

    private function perform(ThrottleRequests $limiter, Request $request, array $quotas): int
    {
        $next = static fn () => response('ok', 200);
        foreach (array_reverse($quotas) as [$limit,$minutes,$prefix]) {
            $following=$next;
            $next=static fn ($r) => $limiter->handle($r,$following,$limit,$minutes,$prefix);
        }
        return $next($request)->getStatusCode();
    }

    private function assertThrottled(Closure $action): void
    {
        try {
            $action();
            $this->fail('Quota failed to stop excess requests.');
        } catch (HttpException $error) {
            $this->assertSame(429,$error->getStatusCode());
            $this->assertArrayHasKey('Retry-After',$error->getHeaders());
        }
    }

    public function test_scientific_read_and_write_routes_keep_shared_numeric_limits_and_access_guards(): void
    {
        $actions=[
            'agriculture.index'=>'permission:agriculture.view',
            'agriculture.store'=>'permission:agriculture.create',
            'agricultural-profiles.index'=>'permission:agriculture.view',
            'agricultural-profiles.sources.verify'=>'permission:agriculture.approve',
            'agricultural-profiles.citations.store'=>'permission:agriculture.update',
            'agricultural-profiles.publish'=>'permission:agriculture.approve',
            'agricultural-profiles.unpublish'=>'permission:agriculture.approve',
        ];
        foreach ($actions as $name=>$permission) {
            $route=Route::getRoutes()->getByName('api.v1.admin.'.$name);
            $this->assertNotNull($route,$name);
            foreach (['stateful.session','sensitive.no-cache','auth:web','session.security','account.active','admin.2fa','role:super_admin',$permission] as $guard) {
                $this->assertContains($guard,$route->gatherMiddleware(),$name);
            }
            $expected=[[60,1,self::TOTAL]];
            if (!str_ends_with($name,'.index')) $expected[]=[10,1,self::WRITE];
            $this->assertSame($expected,$this->quotas($name),$name);
        }
    }

    public function test_read_bursts_and_unrelated_quota_do_not_exhaust_scientific_writes_but_all_writes_remain_bounded(): void
    {
        $limiter=$this->limiter();
        $request=$this->requestAs(2147483000);
        $legacy=[[10,1,'']];
        for ($i=0;$i<10;$i++) $this->assertSame(200,$this->perform($limiter,$request,$legacy));
        $this->assertThrottled(fn ()=>$this->perform($limiter,$request,$legacy));
        $read=$this->quotas('agriculture.index');
        $profileRead=$this->quotas('agricultural-profiles.index');
        for ($i=0;$i<14;$i++) {
            $this->assertSame(200,$this->perform($limiter,$request,$i%2===0?$read:$profileRead));
        }
        // Creating a source, verifying it, attaching a citation, and publishing are a single legitimate review workflow.
        $actions=['agriculture.store','agricultural-profiles.sources.verify','agriculture.store',
            'agricultural-profiles.citations.store','agricultural-profiles.publish'];
        foreach ($actions as $action) $this->assertSame(200,$this->perform($limiter,$request,$this->quotas($action)));
        $cite=$this->quotas('agricultural-profiles.citations.store');
        for ($i=0;$i<5;$i++) $this->assertSame(200,$this->perform($limiter,$request,$cite));
        $this->assertThrottled(fn ()=>$this->perform($limiter,$request,$this->quotas('agricultural-profiles.unpublish')));
        $this->assertSame(200,$this->perform($limiter,$request,$read));
        $this->assertSame(200,$this->perform($limiter,$this->requestAs(2147483001),$cite));
    }

    public function test_aggregate_agriculture_quota_still_blocks_all_routes_at_sixty(): void
    {
        $limiter=$this->limiter();
        $request=$this->requestAs(2147483000);
        $read=$this->quotas('agriculture.index');
        $profile=$this->quotas('agricultural-profiles.index');
        for ($i=0;$i<60;$i++) $this->assertSame(200,$this->perform($limiter,$request,$i%2===0?$read:$profile));
        $this->assertThrottled(fn ()=>$this->perform($limiter,$request,$this->quotas('agricultural-profiles.citations.store')));
        $this->assertThrottled(fn ()=>$this->perform($limiter,$request,$read));
        $this->assertSame(200,$this->perform($limiter,$this->requestAs(2147483002),$read));
    }
}

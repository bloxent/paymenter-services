<?php
// tests/panel.php: another owner at a real Pterodactyl 1. KEYS holds {"url", "app_key"} of a test panel. Takes one server there, gives it to another account and back.
chdir('/app'); require '/app/vendor/autoload.php'; $app = require '/app/bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Category, Currency, Order, Product, Server, Service, User}; use Illuminate\Support\Facades\{DB, Http, Mail, Queue}; use Illuminate\Support\Str; use Paymenter\Extensions\Others\BloxentServices\{Owner, Set};
$keys = json_decode(getenv('KEYS'), true); Mail::fake(); Queue::fake(); Set::$is['owner'] = 'self'; Set::$is['without'] = [];
$api = fn (string $way, string $to, array $with = []) => Http::withToken($keys['app_key'])->acceptJson()->$way(rtrim($keys['url'], '/').'/api/application'.$to, $with)->throw()->json();
$there = collect($api('get', '/servers', ['per_page' => 50])['data'])->pluck('attributes')->firstWhere('name', 'Lobby') ?? exit("no server Lobby there\n");
$details = fn (array $with) => $api('patch', "/servers/{$there['id']}/details", $with + ['name' => $there['name'], 'user' => $there['user'], 'external_id' => $there['external_id'], 'description' => $there['description']]);
DB::beginTransaction();
try {
    $code = Currency::first()->code; $who = fn (string $m) => User::withoutEvents(fn () => tap(User::create(['first_name' => 'Nia', 'last_name' => 'Test', 'email' => $m, 'password' => Str::random(20)]), fn ($u) => $u->forceFill(['email_verified_at' => now()])->saveQuietly()));
    $a = $who('owner-a@example.test'); $b = $who('owner-b@example.test'); $s = Server::create(['name' => 'p', 'extension' => 'Pterodactyl', 'type' => 'server', 'enabled' => true]); foreach (['host' => $keys['url'], 'api_key' => $keys['app_key']] as $k => $v) $s->settings()->create(['key' => $k, 'value' => $v]);
    $c = Category::create(['name' => 'T', 'slug' => Str::lower(Str::random(9))]); $p = Product::create(['name' => 'Box', 'slug' => Str::lower(Str::random(9)), 'category_id' => $c->id, 'server_id' => $s->id]); $plan = $p->plans()->create(['name' => 'm', 'type' => 'recurring', 'billing_period' => 1, 'billing_unit' => 'month']);
    $o = Order::withoutEvents(fn () => Order::create(['user_id' => $a->id, 'currency_code' => $code])); $one = Service::withoutEvents(fn () => $o->services()->create(['user_id' => $a->id, 'product_id' => $p->id, 'plan_id' => $plan->id, 'price' => 5, 'quantity' => 1, 'currency_code' => $code, 'status' => 'active', 'expires_at' => now()->addDays(20)]))->fresh();
    $details(['external_id' => (string) $one->id]);
    $done = Owner::take(basename(Owner::invite($one)), $b); $now = $api('get', "/servers/{$there['id']}")['attributes']; $user = $api('get', "/users/{$now['user']}")['attributes'];
    $ok = $done && $user['email'] === 'owner-b@example.test' && $now['external_id'] === (string) $one->id && $now['name'] === $there['name'] && $one->fresh()->user_id === $b->id;
    echo $ok ? "right: the panel has the new owner\n" : "WRONG\n";
} catch (Throwable $e) { $ok = false; echo 'BROKE '.$e::class.' '.str_replace($keys['app_key'], '-', $e->getMessage().' '.($e->getPrevious()?->getMessage() ?? ''))."\n"; } finally { DB::rollBack(); $details([]); }
exit($ok ? 0 : 1);

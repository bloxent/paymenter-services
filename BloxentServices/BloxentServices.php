<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Events\Invoice\Paid;
use App\Events\Invoice\Updated as InvoiceUpdated;
use App\Events\Service\Updated as ServiceUpdated;
use App\Helpers\ExtensionHelper;
use App\Livewire\Services\Show;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentServices\Livewire\Join;
use Paymenter\Extensions\Others\BloxentServices\Livewire\Leave;
use Paymenter\Extensions\Others\BloxentServices\Livewire\More;
use Paymenter\Extensions\Others\BloxentServices\Livewire\SameDay;
use Paymenter\Extensions\Others\BloxentServices\Livewire\Shared;
use Paymenter\Extensions\Others\BloxentServices\Livewire\Take;
use Paymenter\Extensions\Others\BloxentServices\Models\Ask;
use Paymenter\Extensions\Others\BloxentServices\Models\Leaving;
use Paymenter\Extensions\Others\BloxentServices\Models\Pause;
use Paymenter\Extensions\Others\BloxentServices\Models\Reason;
use Paymenter\Extensions\Others\BloxentServices\Models\Seat;

use function Livewire\on;

#[ExtensionMeta(
    name: 'Services',
    description: 'Pause a service, pay ahead, all bills on one day, friends, another owner, a clock, and why people leave.',
    version: '1.1.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-services',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cmVjdCB4PSIxMiIgeT0iMTIiIHdpZHRoPSIxMDQiIGhlaWdodD0iMTA0IiByeD0iMjciIGZpbGw9IiM4RTg3RTAiLz48cmVjdCB4PSI0MSIgeT0iMzgiIHdpZHRoPSIxNyIgaGVpZ2h0PSI1MiIgcng9IjgiIGZpbGw9IiNGMkFCNjIiLz48cmVjdCB4PSI3MCIgeT0iMzgiIHdpZHRoPSIxNyIgaGVpZ2h0PSI1MiIgcng9IjgiIGZpbGw9IiNGMkFCNjIiLz48L3N2Zz4=',
)]
class BloxentServices extends Extension
{
    private const string PATH = 'extensions/Others/BloxentServices/database/migrations';

    public function getConfig($values = []): array
    {
        try {
            $products = Product::orderBy('name')->pluck('name', 'id')->map(fn (string $name, int $id): array => ['value' => (string) $id, 'label' => $name])->values()->all();
        } catch (Exception) {
            $products = [];
        }

        return [
            ['name' => 'days', 'type' => 'number', 'label' => 'Longest pause in days', 'default' => 30, 'min_value' => 0, 'max_value' => 180, 'required' => false, 'description' => 'The server is off and the paid days wait. It still takes up its place. 0: no pauses.'],
            ['name' => 'pauses', 'type' => 'number', 'label' => 'Pauses for each service in a year', 'default' => 2, 'min_value' => 1, 'max_value' => 24, 'required' => false],
            ['name' => 'fee', 'type' => 'text', 'label' => 'A pause costs once', 'placeholder' => 'EUR=2, USD=2.50', 'required' => false, 'validation' => ['nullable', function ($name, $value, $fail): void {
                Set::money($value) === null && $fail('Write it like EUR=2, USD=2.50');
            }], 'description' => 'The pause begins when the bill is paid. Empty: nothing.'],
            ['name' => 'share', 'type' => 'number', 'label' => 'Percent of each paid day that a pause uses up', 'default' => 0, 'min_value' => 0, 'max_value' => 90, 'required' => false, 'description' => 'For the place that stays taken. 20: five days of rest use one paid day.'],
            ['name' => 'clock', 'type' => 'checkbox', 'label' => 'A clock on the page of a service', 'default' => true, 'required' => false, 'description' => 'Counts down to the next thing: the paid time is over, the server turns off, it is deleted, a pause ends.'],
            ['name' => 'ahead', 'type' => 'number', 'label' => 'How many months can be paid ahead', 'default' => 12, 'min_value' => 0, 'max_value' => 36, 'required' => false, 'description' => '0: nobody can pay early.'],
            ['name' => 'steps', 'type' => 'text', 'label' => 'Less for paying ahead', 'placeholder' => '6=5, 12=10', 'required' => false, 'validation' => ['nullable', function ($name, $value, $fail): void {
                Set::steps($value) === null && $fail('Write it like 6=5, 12=10: from 6 months on 5 percent less, from 12 months on 10 percent.');
            }], 'description' => 'Months and percent. Empty: the price stays the same.'],
            ['name' => 'dates', 'type' => 'checkbox', 'label' => 'People can put all their bills on one day of the month', 'default' => true, 'required' => false],
            ['name' => 'seats', 'type' => 'number', 'label' => 'Friends for each service', 'default' => 5, 'min_value' => 0, 'max_value' => 50, 'required' => false, 'description' => 'They can use the server and pay for it, and see nothing of the account. 0: nobody can share.'],
            ['name' => 'leaving', 'type' => 'checkbox', 'label' => 'Ask why somebody cancels', 'default' => true, 'required' => false, 'description' => 'The reasons, and what you offer for each, stand under Services in the admin menu.'],
            ['name' => 'approve', 'type' => 'select', 'label' => 'Your team looks at it before a service is cancelled', 'default' => 'off', 'options' => [['value' => 'off', 'label' => 'No, it is cancelled as the customer says'], ['value' => 'immediate', 'label' => 'Only when it should end at once'], ['value' => 'all', 'label' => 'Always']], 'required' => false],
            ['name' => 'approve_days', 'type' => 'number', 'label' => 'Days your team has for it', 'default' => 3, 'min_value' => 1, 'max_value' => 14, 'required' => false, 'description' => 'Then it is cancelled by itself, and always before the next bill would count.'],
            ['name' => 'owner', 'type' => 'select', 'label' => 'People can give a service to somebody else', 'default' => 'team', 'options' => [['value' => 'off', 'label' => 'No'], ['value' => 'team', 'label' => 'Yes, and your team says yes first'], ['value' => 'self', 'label' => 'Yes, by themselves']], 'required' => false, 'description' => 'With Bridge, Machines and Pterodactyl the server goes along by itself. With other servers your team always says yes first.'],
            ['name' => 'without', 'type' => 'select', 'label' => 'Products that cannot be paused, paid ahead, shared or given away', 'multiple' => true, 'database_type' => 'array', 'options' => $products, 'required' => false],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxservices', __DIR__.'/resources/views');
        Lang::addNamespace('bxservices', __DIR__.'/lang');
        foreach (['more' => More::class, 'same-day' => SameDay::class, 'shared' => Shared::class, 'join' => Join::class, 'take' => Take::class] as $name => $class) {
            Livewire::component("bxservices.$name", $class);
        }
        foreach ([Pause::class, Reason::class, Leaving::class, Ask::class] as $one) {
            Gate::policy($one, ServicesPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxservices.view' => 'View pauses and why people leave', 'admin.bxservices.update' => 'End pauses, change reasons and offers']);

        $number = fn (string $name, int $else): int => max(0, (int) ($this->config($name) ?? $else));
        $without = $this->config('without');
        Set::$is = [
            'days' => $number('days', 30), 'pauses' => $number('pauses', 2), 'ahead' => $number('ahead', 12), 'steps' => Set::steps($this->config('steps')) ?? [],
            'dates' => (bool) ($this->config('dates') ?? true), 'seats' => $number('seats', 5), 'leaving' => (bool) ($this->config('leaving') ?? true),
            'fee' => Set::money($this->config('fee')) ?? [], 'share' => min(90, $number('share', 0)), 'clock' => (bool) ($this->config('clock') ?? true),
            'approve' => in_array($this->config('approve'), ['immediate', 'all'], true) ? $this->config('approve') : 'off', 'approve_days' => min(14, max(1, $number('approve_days', 3))),
            'owner' => in_array($this->config('owner'), ['off', 'self'], true) ? $this->config('owner') : 'team',
            'without' => array_map(intval(...), is_array($without) ? $without : (json_decode((string) $without, true) ?: [])),
        ];
        if (Set::$is['leaving'] || Set::$is['approve'] !== 'off') {
            Livewire::component('services.cancel', Leave::class);
        }

        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('/services/{service}/more', More::class)->name('bxservices.more')->whereNumber('service')->middleware('can:view,service');
            Route::get('/account/same-day', SameDay::class)->name('bxservices.dates');
            Route::get('/account/shared', Shared::class)->name('bxservices.shared');
            Route::get('/take/{token}', Take::class)->name('bxservices.take')->where('token', '[A-Za-z0-9]{48}');
            Route::get('/shared/{token}', Join::class)->name('bxservices.join')->where('token', '[A-Za-z0-9]{48}');
        });
        Event::listen('navigation.account', fn (): array => array_values(array_filter([$this->datesLink(), $this->sharedLink()])));

        on('render', fn ($component) => $component instanceof Show ? function (string $html, callable $replace) use ($component) {
            $ours = self::onService($component->service);
            $at = strrpos($html, '</');
            if ($ours !== '' && $at !== false) {
                $replace(substr($html, 0, $at).$ours.substr($html, $at));
            }
        } : null);

        Event::listen(ServiceUpdated::class, fn (ServiceUpdated $event) => Pauses::changed($event->service));
        Event::listen(Paid::class, function (Paid $event): void {
            Dates::paid($event->invoice);
            Fee::paid($event->invoice);
        });
        Event::listen(InvoiceUpdated::class, fn (InvoiceUpdated $event) => $event->invoice->wasChanged('status') && $event->invoice->status === 'cancelled' ? Dates::gone($event->invoice) : null);
        Event::listen('eloquent.creating: '.InvoiceItem::class, fn (InvoiceItem $item) => Stay::writing($item) ?? null);
        // What Guard asks when somebody wants their data, or wants to be forgotten.
        Event::listen('bxguard.data', fn (User $user): array => ['shared_with_me' => Seats::of($user)->map(fn (Seat $one): array => ['service' => $one->service->label, 'rights' => $one->rights])->all(), 'my_wishes' => Ask::where('user_id', $user->id)->orWhere('to_id', $user->id)->get(['kind', 'state', 'what', 'answer', 'created_at'])->toArray(), 'why_i_left' => Leaving::where('user_id', $user->id)->get(['said', 'result', 'created_at'])->toArray()]);
        Event::listen('bxguard.forget', function (User $user): void {
            Seat::where('user_id', $user->id)->orWhereIn('service_id', $user->services()->pluck('id'))->delete();
            Ask::where('user_id', $user->id)->orWhere('to_id', $user->id)->delete();
            Leaving::where('user_id', $user->id)->update(['said' => null, 'user_id' => null]);
        });

        if (app()->runningInConsole()) {
            Schedule::call(function (): void {
                Pauses::run();
                Asks::run();
            })->name('bxservices-pauses')->everyTenMinutes()->withoutOverlapping(30)->onOneServer();
            Schedule::call(function (): void {
                Ahead::run();
                Dates::run();
                Seat::whereNull('user_id')->where('dies_at', '<', now()->subDay())->delete();
            })->name('bxservices-tidy')->dailyAt('23:30')->withoutOverlapping(60)->onOneServer();
        }
    }

    /** What stands at the end of the page of a service. */
    public static function onService(Service $service): string
    {
        if ($service->user_id !== Auth::id() || $service->status === Service::STATUS_CANCELLED) {
            return '';
        }
        $pause = Pauses::of($service);
        $has = array_keys(array_filter(['pause' => $pause || Pauses::stops($service) === null, 'ahead' => Ahead::stops($service) === null || Ahead::open($service), 'seats' => Set::$is['seats'] > 0 && Set::covers($service)]));
        Owner::stops($service) === null && $has[] = 'owner';
        $canReturn = Stay::canReturn($service);
        $wish = Ask::of($service, 'cancel');
        $clock = Clock::of($service);

        return $has || $canReturn || $wish || $clock ? view('bxservices::on-service', compact('service', 'pause', 'has', 'canReturn', 'wish', 'clock'))->render() : '';
    }

    private function datesLink(): ?array
    {
        if (! Set::$is['dates'] || ! Auth::check() || Auth::user()->services()->where('status', Service::STATUS_ACTIVE)->whereNotNull('expires_at')->count() < 2) {
            return null;
        }

        return ['name' => __('bxservices::t.dates'), 'route' => 'bxservices.dates', 'icon' => 'ri-calendar-check', 'priority' => 62];
    }

    private function sharedLink(): ?array
    {
        return Auth::check() && Seat::where('user_id', Auth::id())->exists() ? ['name' => __('bxservices::t.shared'), 'route' => 'bxservices.shared', 'icon' => 'ri-group', 'priority' => 61] : null;
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}

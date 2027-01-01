<?php

namespace Paymenter\Extensions\Others\BloxentServices\Admin\Resources;

use App\Admin\Resources\ServiceResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentServices\Asks;
use Paymenter\Extensions\Others\BloxentServices\Models\Ask;
use Paymenter\Extensions\Others\BloxentServices\Refused;

class AskResource extends Resource
{
    public const array KINDS = ['cancel' => 'Cancel', 'owner' => 'Another owner', 'pause' => 'Paid pause'];

    public const array STATES = ['waits' => 'Waits for you', 'open' => 'Waits for the customer', 'done' => 'Done', 'no' => 'Not done', 'back' => 'Taken back'];

    protected static ?string $model = Ask::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-question-answer-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Services';

    protected static ?string $modelLabel = 'wish';

    protected static ?string $pluralModelLabel = 'wishes';

    protected static ?string $slug = 'bloxent-services-wishes';

    protected static ?int $navigationSort = 0;

    public static function getNavigationBadge(): ?string
    {
        return ($count = Ask::where('state', 'waits')->count()) ? (string) $count : null;
    }

    private static function about(Ask $one): ?string
    {
        return match ($one->kind) {
            'cancel' => (($one->what['type'] ?? '') === 'immediate' ? 'At once. ' : 'At the end of the paid time. ').($one->what['reason'] ?? ''),
            'owner' => $one->to ? 'To '.$one->to->email : 'The new owner has not agreed yet',
            default => ($one->what['days'] ?? 0).' days',
        };
    }

    public static function table(Table $table): Table
    {
        $try = function (callable $do): void {
            try {
                $do();
                Notification::make()->success()->title('The customer knows')->send();
            } catch (Refused $e) {
                Notification::make()->danger()->title(__('bxservices::t.'.$e->getMessage()))->send();
            }
        };
        $waits = fn (Ask $record): bool => $record->state === 'waits';

        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['service.product', 'user', 'to']))->emptyStateHeading('Nothing to decide')
            ->columns([
                TextColumn::make('kind')->label('Wish')->formatStateUsing(fn (string $state): string => self::KINDS[$state] ?? $state)->description(fn (Ask $record): ?string => self::about($record))->wrap(),
                TextColumn::make('service.label')->label('Service')->url(fn (Ask $record): ?string => $record->service && auth()->user()->hasPermission('admin.services.view') ? ServiceResource::getUrl('edit', ['record' => $record->service]) : null)->description(fn (Ask $record): ?string => $record->user?->email),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state)->color(fn (string $state): string => ['waits' => 'warning', 'done' => 'success'][$state] ?? 'gray')->description(fn (Ask $record): ?string => $record->state === 'waits' && $record->dies_at ? 'By itself '.$record->dies_at->diffForHumans() : $record->answer)->wrap(),
                TextColumn::make('created_at')->label('When')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('state')->label('State')->options(self::STATES), SelectFilter::make('kind')->label('Wish')->options(self::KINDS)])
            ->recordActions([
                Action::make('yes')->label('Yes')->color('success')->authorize('update')->visible($waits)->modalHeading('Say yes')
                    ->modalDescription(fn (Ask $record): string => $record->kind === 'cancel' ? 'The service is cancelled as the customer asked.' : 'The service, its price and its paid days go to the new owner. With Bridge, Machines and Pterodactyl the server goes along by itself. With others, change the owner there first.')
                    ->schema([Textarea::make('answer')->label('A few words')->maxLength(500)->helperText('The customer reads them. They may stay empty.')])->modalSubmitActionLabel('Yes, do it')
                    ->action(fn (Ask $record, array $data) => $try(fn () => Asks::yes($record, (string) ($data['answer'] ?? '')))),
                Action::make('no')->label('No')->color('danger')->authorize('update')->visible($waits)->modalHeading('Say no')
                    ->schema([Textarea::make('answer')->label('Why')->maxLength(500)->required()->helperText('The customer reads it. In many countries a customer may always cancel: say no only when it is a mistake.')])->modalSubmitActionLabel('Say no')
                    ->action(fn (Ask $record, array $data) => $try(fn () => Asks::no($record, (string) $data['answer']))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => AskResource\Pages\ManageAsks::route('/')];
    }
}

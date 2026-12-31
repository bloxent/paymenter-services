<?php

namespace Paymenter\Extensions\Others\BloxentServices\Admin\Resources;

use App\Admin\Resources\ServiceResource;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentServices\Models\Pause;
use Paymenter\Extensions\Others\BloxentServices\Pauses;

class PauseResource extends Resource
{
    protected static ?string $model = Pause::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-pause-circle-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Services';

    protected static ?string $modelLabel = 'pause';

    protected static ?string $slug = 'bloxent-services-pauses';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        $on = fn (Pause $record): bool => $record->ended_at === null;

        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['service.product', 'service.user']))->emptyStateHeading('Nothing rests')
            ->columns([
                TextColumn::make('service.label')->label('Service')->url(fn (Pause $record): ?string => $record->service && auth()->user()->hasPermission('admin.services.view') ? ServiceResource::getUrl('edit', ['record' => $record->service]) : null)->description(fn (Pause $record): ?string => $record->service?->user?->email),
                TextColumn::make('days_left')->label('Paid days that wait')->numeric(),
                TextColumn::make('until')->label('Goes on by itself')->dateTime()->sortable(),
                TextColumn::make('state')->label('State')->state(fn (Pause $record): string => $record->ended_at ? 'Over since '.$record->ended_at->isoFormat('LL') : ($record->is_locked ? 'Held by your team' : 'Rests')),
            ])
            ->filters([TernaryFilter::make('ended_at')->label('Over')->nullable()->default(false)])
            ->recordActions([
                Action::make('end')->label('Go on now')->color('success')->authorize('update')->visible($on)->requiresConfirmation()->modalDescription('The server starts, and the service ends as many days from today as were left.')->action(fn (Pause $record) => Pauses::end($record)),
                Action::make('lock')->label(fn (Pause $record): string => $record->is_locked ? 'Let go' : 'Hold')->color('gray')->authorize('update')->visible($on)->requiresConfirmation()->modalDescription(fn (Pause $record): string => $record->is_locked ? 'The customer can go on again, and it goes on by itself on its day.' : 'Neither the customer nor the day turns the server on again, only your team.')->action(fn (Pause $record) => $record->update(['is_locked' => ! $record->is_locked])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => PauseResource\Pages\ManagePauses::route('/')];
    }
}

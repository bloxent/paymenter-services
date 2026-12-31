<?php

namespace Paymenter\Extensions\Others\BloxentServices\Admin\Resources;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentServices\Models\Leaving;
use Paymenter\Extensions\Others\BloxentServices\Models\Reason;

class LeavingResource extends Resource
{
    public const array RESULTS = ['left' => 'Cancelled', 'stayed' => 'Stayed for less', 'pause' => 'Looked at a pause', 'ticket' => 'Wrote to you', 'came_back' => 'Cancelled and came back'];

    protected static ?string $model = Leaving::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-door-open-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Services';

    protected static ?string $modelLabel = 'answer';

    protected static ?string $navigationLabel = 'Why people leave';

    protected static ?string $pluralModelLabel = 'why people leave';

    protected static ?string $slug = 'bloxent-services-leaving';

    protected static ?int $navigationSort = 2;

    /** The last ninety days in one line. */
    public static function sum(): ?string
    {
        $all = Leaving::where('created_at', '>', now()->subDays(90))->with('reason')->get();
        if ($all->isEmpty()) {
            return null;
        }
        $gone = $all->where('result', 'left');
        $most = $gone->groupBy('reason_id')->sortByDesc->count()->take(3)->map(fn ($some): string => ($some->first()->reason?->said() ?? 'No reason').' ('.$some->count().')')->join(', ');

        return 'Last 90 days: '.$gone->count().' cancelled, '.($all->count() - $gone->count()).' did something else first.'.($most ? ' Most often: '.$most.'.' : '');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['reason', 'service.product', 'user']))->emptyStateHeading('Nobody wanted to leave')
            ->columns([
                TextColumn::make('why')->label('Reason')->state(fn (Leaving $record): string => $record->reason?->said() ?? 'No reason')->description(fn (Leaving $record): ?string => $record->said)->wrap(),
                TextColumn::make('result')->label('What came of it')->formatStateUsing(fn (string $state): string => self::RESULTS[$state] ?? $state)->description(fn (Leaving $record): ?string => $record->bills_left ? "$record->percent % less, $record->bills_left bills left" : null),
                TextColumn::make('service.label')->label('Service')->placeholder('Deleted')->description(fn (Leaving $record): ?string => $record->user?->email),
                TextColumn::make('created_at')->label('When')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('result')->label('What came of it')->options(self::RESULTS), SelectFilter::make('reason_id')->label('Reason')->options(fn (): array => Reason::orderBy('sort')->get()->mapWithKeys(fn (Reason $one): array => [$one->id => $one->said()])->all())]);
    }

    public static function getPages(): array
    {
        return ['index' => LeavingResource\Pages\ManageLeavings::route('/')];
    }
}

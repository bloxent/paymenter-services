<?php

namespace Paymenter\Extensions\Others\BloxentServices\Admin\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentServices\Models\Reason;

class ReasonResource extends Resource
{
    protected static ?string $model = Reason::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-list-check-2';

    protected static string|\UnitEnum|null $navigationGroup = 'Services';

    protected static ?string $modelLabel = 'reason to leave';

    protected static ?string $pluralModelLabel = 'reasons to leave';

    protected static ?string $slug = 'bloxent-services-reasons';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        $less = fn (Get $get): bool => $get('offer') === 'percent';

        return $schema->columns(1)->components([
            TextInput::make('name')->label('Reason')->maxLength(120)->required(fn (?Reason $record): bool => ! $record?->key)->placeholder(fn (?Reason $record): ?string => $record?->key ? $record->said() : null)->helperText(fn (?Reason $record): string => $record?->key ? 'Empty: our own words, in the language of each customer.' : 'Every customer reads it as you write it.'),
            Select::make('offer')->label('What you offer then')->options(Reason::OFFERS)->default('none')->required()->live(),
            TextInput::make('percent')->label('Percent less')->numeric()->minValue(1)->maxValue(100)->default(20)->required($less)->visible($less),
            TextInput::make('bills')->label('For how many bills')->numeric()->minValue(1)->maxValue(24)->default(3)->required($less)->visible($less)->helperText('Only for people who paid at least once, and once a year for each of them.'),
            Toggle::make('is_on')->label('Can be chosen')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->paginated(false)
            ->columns([
                TextColumn::make('said')->label('Reason')->state(fn (Reason $record): string => $record->said())->wrap(),
                TextColumn::make('offer')->label('Offer')->formatStateUsing(fn (Reason $record): string => $record->offer === 'percent' ? "$record->percent % less for $record->bills bills" : (Reason::OFFERS[$record->offer] ?? $record->offer)),
                TextColumn::make('is_on')->label('State')->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ReasonResource\Pages\ManageReasons::route('/')];
    }
}

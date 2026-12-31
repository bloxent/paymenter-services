<?php

namespace Paymenter\Extensions\Others\BloxentServices\Admin\Resources\ReasonResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentServices\Admin\Resources\ReasonResource;

class ManageReasons extends ManageRecords
{
    protected static string $resource = ReasonResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()];
    }
}

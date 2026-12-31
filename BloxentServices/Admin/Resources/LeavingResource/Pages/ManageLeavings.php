<?php

namespace Paymenter\Extensions\Others\BloxentServices\Admin\Resources\LeavingResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentServices\Admin\Resources\LeavingResource;

class ManageLeavings extends ManageRecords
{
    protected static string $resource = LeavingResource::class;

    public function getSubheading(): ?string
    {
        return LeavingResource::sum();
    }
}

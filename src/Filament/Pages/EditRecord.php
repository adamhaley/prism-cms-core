<?php

declare(strict_types=1);

namespace PrismCms\Filament\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord as FilamentEditRecord;

/**
 * The edit screen every Prism resource extends, in the package and in sites: Delete
 * sits with Save and Cancel at the foot of the form instead of in the page header.
 */
abstract class EditRecord extends FilamentEditRecord
{
    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            $this->getDeleteFormAction(),
        ];
    }

    /**
     * Override to change or hide (`->hidden()`) the delete button.
     */
    protected function getDeleteFormAction(): Action
    {
        return DeleteAction::make()->outlined();
    }
}

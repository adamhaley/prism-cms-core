<?php

declare(strict_types=1);

namespace PrismCms\Filament\Resources\AuthorizedEmails\Pages;

use Filament\Resources\Pages\ManageRecords;
use PrismCms\Filament\Resources\AuthorizedEmails\AuthorizedEmailResource;

class ManageAuthorizedEmails extends ManageRecords
{
    protected static string $resource = AuthorizedEmailResource::class;
}

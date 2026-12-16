<?php

declare(strict_types=1);

namespace PrismCms\Filament\Resources\Pages\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use PrismCms\Filament\Resources\Pages\PageResource;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return [
            'top' => Tab::make('Top level')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('parent_id')),
            'all' => Tab::make('All pages'),
        ];
    }

    /**
     * Only the top-level tab can be dragged into order; child pages are reordered in their parent's
     * "Child pages" tab. The nav and children() order each level on its own, so a drag in one flat
     * list of every level would reshuffle sort_order across unrelated parents. That list sorts by
     * path instead, which keeps a section's pages together under their parent.
     *
     * Closures, because the table is built before a tab switch updates activeTab.
     */
    public function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order', fn (): bool => $this->activeTab !== 'all')
            ->defaultSort(fn (): string => $this->activeTab === 'all' ? 'path' : 'sort_order');
    }
}

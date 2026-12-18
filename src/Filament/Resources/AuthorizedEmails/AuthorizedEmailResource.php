<?php

declare(strict_types=1);

namespace PrismCms\Filament\Resources\AuthorizedEmails;

use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use PrismCms\Enums\UserRole;
use PrismCms\Filament\Resources\AuthorizedEmails\Pages\ManageAuthorizedEmails;
use PrismCms\Models\AuthorizedEmail;
use UnitEnum;

/** Who may sign in to the admin, and as what. Admins only (AuthorizedEmailPolicy). */
class AuthorizedEmailResource extends Resource
{
    protected static ?string $model = AuthorizedEmail::class;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Admin access';

    protected static ?string $modelLabel = 'allowed email';

    protected static ?string $recordTitleAttribute = 'email';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('email')
                ->email()
                ->required()
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (string $state): string => AuthorizedEmail::normalize($state))
                ->helperText('The Google account that signs in with it.'),
            Select::make('role')
                ->options(UserRole::class)
                ->default(UserRole::Editor)
                ->required()
                ->helperText('Editors edit content. Admins also manage site settings, system pages and this list.'),
            Toggle::make('is_active')
                ->label('Active')
                ->default(true)
                ->helperText('Turn off to stop this person signing in, from their next click.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('email')
            ->columns([
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('role')->badge()->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('updated_at')->label('Changed')->since()->sortable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAuthorizedEmails::route('/')];
    }
}

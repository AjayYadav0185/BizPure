<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SettingsResource\Pages;
use App\Filament\Resources\SettingsResource\RelationManagers;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SettingsResource extends Resource
{
    protected static ?string $model = Setting::class;

    protected static ?string $navigationIcon = 'heroicon-c-settings';

    protected static ?string $navigationLabel = 'Platform Settings';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Coin System')
                    ->schema([
                        Forms\Components\TextInput::make('coin_price')
                            ->label('Coin Price (₹ per coin)')
                            ->numeric()
                            ->default(10)
                            ->required(),
                        Forms\Components\TextInput::make('min_withdrawal')
                            ->label('Minimum Withdrawal (₹)')
                            ->numeric()
                            ->default(50)
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Jar Management')
                    ->schema([
                        Forms\Components\NumberInput::make('jar_ageing_days')
                            ->label('Jar Ageing Days')
                            ->numeric()
                            ->default(7)
                            ->required(),
                        Forms\Components\TextInput::make('deposit_per_jar')
                            ->label('Deposit per Jar (₹)')
                            ->numeric()
                            ->default(20)
                            ->required(),
                        Forms\Components\TextInput::make('max_jars_allowed')
                            ->label('Max Jars per Customer')
                            ->numeric()
                            ->default(10)
                            ->required(),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Delivery Settings')
                    ->schema([
                        Forms\Components\TextInput::make('cutoff_time')
                            ->label('Cutoff Time')
                            ->hours()
                            ->default('21:00')
                            ->required(),
                        Forms\Components\TextInput::make('holiday_cutoff')
                            ->label('Holiday Notification Cutoff (days)')
                            ->numeric()
                            ->default(3)
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Forms\Components\TextColumn::make('key')
                    ->label('Setting Key')
                    ->searchable(),
                Forms\Components\TextColumn::make('value')
                    ->label('Value'),
                Forms\Components\TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime(),
            ])
            ->filters([])
            ->actions([
                Forms\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSettings::route('/'),
            'create' => Pages\CreateSetting::route('/create'),
            'edit' => Pages\EditSetting::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([ScopesByVendor::class]);
    }
}

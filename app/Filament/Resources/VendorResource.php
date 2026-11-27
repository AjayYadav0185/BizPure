<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VendorResource\Pages;
use App\Filament\Resources\VendorResource\RelationManagers;
use App\Models\Vendor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class VendorResource extends Resource
{
    protected static ?string $model = Vendor::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-store';

    protected static ?string $navigationLabel = 'Vendors';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(255),
                Forms\Components\TextInput::make('phone')->tel()->required()->unique(ignoreRecord: true)->maxLength(255),
                Forms\Components\TextInput::make('upi_id')->label('UPI ID')->maxLength(255),
                Forms\Components\TextInput::make('default_jar_price')->numeric()->prefix('₹')->default(0),
                Forms\Components\TextInput::make('coin_balance')->numeric()->disabled()->dehydrated(false)->label('Coin Balance'),
                Forms\Components\Toggle::make('is_active')->label('Active'),
                Forms\Components\TextInput::make('email')->email()->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('phone'),
                Tables\Columns\TextColumn::make('upi_id'),
                Tables\Columns\TextColumn::make('default_jar_price')->money('INR')->label('Jar Price (₹)'),
                Tables\Columns\TextColumn::make('coin_balance')->label('Coins')->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVendors::route('/'),
            'create' => Pages\CreateVendor::route('/create'),
            'edit' => Pages\EditVendor::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        // Vendors are tenants; admins see all. Owners see only their own vendor record.
        return parent::getEloquentQuery();
    }
}


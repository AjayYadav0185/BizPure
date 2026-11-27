<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeliveryLogResource\Pages;
use App\Filament\Resources\DeliveryLogResource\RelationManagers;
use App\Models\Customer;
use App\Models\DeliveryLog;
use App\Models\Vendor;
use App\Services\DeliveryLogService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeliveryLogResource extends Resource
{
    protected static ?string $model = DeliveryLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Delivery Logs';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->options(fn () => Customer::where('vendor_id', auth()->user()?->vendor_id)->pluck('name', 'id'))
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(fn ($state, $set) => null),
                Forms\Components\TextInput::make('full_jars_delivered')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Forms\Components\TextInput::make('empty_jars_returned')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Forms\Components\TextInput::make('amount_collected_cash')
                    ->numeric()
                    ->prefix('₹')
                    ->default(0),
                Forms\Components\DatePicker::make('delivery_date')
                    ->default(today())
                    ->required(),
                Forms\Components\Textarea::make('notes'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('delivery_date')->label('Date')->date()->sortable(),
                Tables\Columns\TextColumn::make('full_jars_delivered')->label('Full')->sortable(),
                Tables\Columns\TextColumn::make('empty_jars_returned')->label('Empty')->sortable(),
                Tables\Columns\TextColumn::make('amount_billed')->money('INR')->label('Billed (₹)')->sortable(),
                Tables\Columns\TextColumn::make('amount_collected_cash')->money('INR')->label('Cash (₹)'),
                Tables\Columns\TextColumn::make('loggedBy.name')->label('Logged By'),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveryLogs::route('/'),
            'create' => Pages\CreateDeliveryLog::route('/create'),
            'edit' => Pages\EditDeliveryLog::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('vendor_id', auth()->user()?->vendor_id);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [];
    }
}


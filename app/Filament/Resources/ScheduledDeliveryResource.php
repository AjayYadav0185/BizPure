<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ScheduledDeliveryResource\Pages;
use App\Filament\Resources\ScheduledDeliveryResource\RelationManagers;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ScheduledDelivery;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScheduledDeliveryResource extends Resource
{
    protected static ?string $model = ScheduledDelivery::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $navigationLabel = 'Scheduled Deliveries';

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->options(fn () => Customer::where('vendor_id', auth()->user()?->vendor_id)->pluck('name', 'id'))
                    ->required(),
                Forms\Components\Select::make('product_id')
                    ->label('Product')
                    ->relationship('product', 'name')
                    ->options(fn () => Product::where('vendor_id', auth()->user()?->vendor_id)->active()->pluck('name', 'id'))
                    ->required(),
                Forms\Components\TextInput::make('quantity')->numeric()->required()->default(1),
                Forms\Components\DatePicker::make('scheduled_date')->required()->today(),
                Forms\Components\Select::make('preferred_slot')
                    ->options(['Morning' => 'Morning', 'Evening' => 'Evening'])->required(),
                Forms\Components\Select::make('status')
                    ->options(['pending' => 'Pending', 'delivered' => 'Delivered', 'skipped' => 'Skipped', 'cancelled' => 'Cancelled'])
                    ->required()
                    ->default('pending'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('product.name')->label('Product'),
                Tables\Columns\TextColumn::make('quantity')->label('Qty')->sortable(),
                Tables\Columns\TextColumn::make('scheduled_date')->label('Date')->date()->sortable(),
                Tables\Columns\TextColumn::make('preferred_slot')->label('Slot'),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'delivered' => 'Delivered', 'skipped' => 'Skipped', 'cancelled' => 'Cancelled']),
            ])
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
            'index' => Pages\ListScheduledDeliveries::route('/'),
            'create' => Pages\CreateScheduledDelivery::route('/create'),
            'edit' => Pages\EditScheduledDelivery::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('vendor_id', auth()->user()?->vendor_id);
    }
}

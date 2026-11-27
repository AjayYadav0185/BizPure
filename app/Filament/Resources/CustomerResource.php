<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Area;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\URL;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Customers';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('phone')
                    ->required()
                    ->tel()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\Select::make('area_id')
                    ->relationship('area', 'name')
                    ->preload()
                    ->searchable(),
                Forms\Components\TextInput::make('address_room')->maxLength(255),
                Forms\Components\TextInput::make('custom_jar_price')
                    ->numeric()
                    ->prefix('₹')
                    ->helperText('Leave empty to use vendor default jar price.'),
                Forms\Components\TextInput::make('current_due_amount')
                    ->numeric()
                    ->prefix('₹')
                    ->disabled()
                    ->dehydrated(false),
                Forms\Components\TextInput::make('pending_empty_jars')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false),
                Forms\Components\Toggle::make('is_paused')
                    ->label('Pause deliveries'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('phone')->searchable(),
                Tables\Columns\TextColumn::make('area.name')->label('Area'),
                Tables\Columns\TextColumn::make('current_due_amount')
                    ->money('INR')
                    ->sortable()
                    ->label('Due (₹)'),
                Tables\Columns\TextColumn::make('pending_empty_jars')
                    ->label('Empty Jars')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_paused')
                    ->label('Paused'),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\Action::make('qr_sticker')
                    ->label('QR Sticker')
                    ->icon('heroicon-o-qr-code')
                    ->color('warning')
                    ->url(fn ($record) => route('vendor.qr.sticker', $record->portal_token))
                    ->openUrlInNewTab()
                    ->visible(fn () => auth()->user()?->vendor_id),
                Tables\Actions\Action::make('whatsapp_summary')
                    ->label('WhatsApp Summary')
                    ->icon('heroicon-o-phone')
                    ->color('success')
                    ->url(fn ($record) => 'https://wa.me/'.$record->phone.'?text='.urlencode(
                        'Hi '.$record->name.', your water delivery due is ₹'.number_format($record->current_due_amount, 2).
                        ' and pending empty jars: '.$record->pending_empty_jars.'.'
                    ))
                    ->openUrlInNewTab(),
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
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('vendor_id', auth()->user()?->vendor_id);
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerOrderResource\Pages;
use App\Filament\Resources\CustomerOrderResource\RelationManagers;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Vendor;
use App\Services\CoinWalletService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CustomerOrderResource extends Resource
{
    protected static ?string $model = CustomerOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationLabel = 'Customer Orders';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->options(fn () => Customer::where('vendor_id', auth()->user()?->vendor_id)->pluck('name', 'id'))
                    ->required(),
                Forms\Components\TextInput::make('quantity')
                    ->numeric()
                    ->default(1)
                    ->required(),
                Forms\Components\Select::make('preferred_slot')
                    ->options(['Morning' => 'Morning', 'Evening' => 'Evening'])
                    ->required(),
                Forms\Components\Select::make('status')
                    ->options(['pending' => 'Pending', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled'])
                    ->default('pending')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('quantity')->label('Qty')->sortable(),
                Tables\Columns\TextColumn::make('preferred_slot')->label('Slot'),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('ordered_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('fulfilled_at')->dateTime(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled']),
            ])
            ->actions([
                Tables\Actions\Action::make('fulfill_order')
                    ->label('Fulfill Order')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('Fulfill Order')
                    ->modalDescription('Marking this order as fulfilled will deduct 2 coins from your wallet.')
                    ->action(fn ($record) => self::fulfill($record)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function fulfill(CustomerOrder $order): void
    {
        $vendor = $order->vendor;
        $wallet = app(CoinWalletService::class);

        try {
            $wallet->deduct($vendor, 'order_deduction');

            $order->update([
                'status' => 'fulfilled',
                'fulfilled_at' => now(),
            ]);

            Notification::make()
                ->title('Order fulfilled')
                ->success()
                ->body('2 coins deducted. Order #'.$order->id.' is now fulfilled.')
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Cannot fulfill order')
                ->danger()
                ->body($e->getMessage())
                ->send();
        }
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomerOrders::route('/'),
            'create' => Pages\CreateCustomerOrder::route('/create'),
            'edit' => Pages\EditCustomerOrder::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('vendor_id', auth()->user()?->vendor_id);
    }
}


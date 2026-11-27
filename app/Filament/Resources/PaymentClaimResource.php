<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentClaimResource\Pages;
use App\Filament\Resources\PaymentClaimResource\RelationManagers;
use App\Models\Customer;
use App\Models\PaymentClaim;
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

class PaymentClaimResource extends Resource
{
    protected static ?string $model = PaymentClaim::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Payment Claims';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->options(fn () => Customer::where('vendor_id', auth()->user()?->vendor_id)->pluck('name', 'id'))
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->numeric()
                    ->prefix('₹')
                    ->required(),
                Forms\Components\TextInput::make('upi_ref_optional'),
                Forms\Components\Select::make('status')
                    ->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])
                    ->default('pending')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('amount')->money('INR')->label('Amount (₹)')->sortable(),
                Tables\Columns\TextColumn::make('upi_ref_optional')->label('UPI Ref'),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('claimed_at')->dateTime(),
                Tables\Columns\TextColumn::make('reviewed_at')->dateTime(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']),
            ])
            ->actions([
                Tables\Actions\Action::make('approve_payment')
                    ->label('Approve Payment')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Payment')
                    ->modalDescription('Approving will deduct 2 coins and clear the customer\'s due balance.')
                    ->action(fn ($record) => self::approve($record)),
                Tables\Actions\Action::make('reject_payment')
                    ->label('Reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn ($record): bool => $record->status === 'pending')
                    ->action(fn ($record) => self::reject($record)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function approve(PaymentClaim $claim): void
    {
        $vendor = $claim->vendor;
        $customer = $claim->customer;
        $wallet = app(CoinWalletService::class);

        try {
            $wallet->deduct($vendor, 'payment_deduction');

            $customer->update(['current_due_amount' => 0]);

            $claim->update([
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);

            Notification::make()
                ->title('Payment approved')
                ->success()
                ->body('2 coins deducted. Customer due cleared.')
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Cannot approve payment')
                ->danger()
                ->body($e->getMessage())
                ->send();
        }
    }

    public static function reject(PaymentClaim $claim): void
    {
        $claim->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
        ]);
        Notification::make()->title('Payment claim rejected')->warning()->send();
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentClaims::route('/'),
            'create' => Pages\CreatePaymentClaim::route('/create'),
            'edit' => Pages\EditPaymentClaim::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('vendor_id', auth()->user()?->vendor_id);
    }
}


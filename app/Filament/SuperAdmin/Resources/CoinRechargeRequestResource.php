<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\CoinRechargeRequestResource\Pages;
use App\Models\CoinRechargeRequest;
use App\Models\Vendor;
use App\Services\CoinWalletService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CoinRechargeRequestResource extends Resource
{
    protected static ?string $model = CoinRechargeRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Coin Recharges';

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('vendor_id')
                ->label('Vendor')
                ->relationship('vendor', 'name')
                ->required(),
            Forms\Components\TextInput::make('coins_requested')->label('Coins')->numeric()->required(),
            Forms\Components\TextInput::make('amount_paid')->label('Amount Paid (₹)')->numeric()->prefix('₹')->required(),
            Forms\Components\TextInput::make('utr')->label('UTR / Transaction Ref')->required(),
            Forms\Components\Select::make('status')
                ->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('vendor.name')->label('Vendor')->searchable(),
                Tables\Columns\TextColumn::make('coins_requested')->label('Coins')->sortable(),
                Tables\Columns\TextColumn::make('amount_paid')->money('INR')->label('Paid (₹)'),
                Tables\Columns\TextColumn::make('utr')->label('UTR'),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('reviewed_at')->dateTime()->label('Reviewed At'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Approve & Credit Coins')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Recharge')
                    ->modalDescription('Approving will credit the coins to the vendor\'s wallet and write a ledger entry.')
                    ->action(function (CoinRechargeRequest $record) {
                        if ($record->status !== 'pending') {
                            Notification::make()->title('Already processed')->warning()->send();
                            return;
                        }
                        $vendor = Vendor::find($record->vendor_id);
                        app(CoinWalletService::class)->recharge($vendor, (int) $record->coins_requested);
                        $record->update([
                            'status' => 'approved',
                            'reviewed_at' => now(),
                            'reviewed_by' => auth()->id(),
                        ]);
                        Notification::make()->title('Coins credited to '.$vendor->name)->success()->send();
                    })
                    ->visible(fn (CoinRechargeRequest $record): bool => $record->status === 'pending'),
                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->action(function (CoinRechargeRequest $record) {
                        $record->update([
                            'status' => 'rejected',
                            'reviewed_at' => now(),
                            'reviewed_by' => auth()->id(),
                        ]);
                        Notification::make()->title('Recharge rejected')->warning()->send();
                    })
                    ->visible(fn (CoinRechargeRequest $record): bool => $record->status === 'pending'),
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListCoinRechargeRequests::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([\App\Scopes\ScopesByVendor::class]);
    }
}

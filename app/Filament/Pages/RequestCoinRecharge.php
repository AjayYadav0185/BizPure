<?php

namespace App\Filament\Pages;

use App\Models\CoinRechargeRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class RequestCoinRecharge extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Top Up Coins';

    protected static ?string $title = 'Request Coin Recharge';

    protected static ?string $slug = 'request-coin-recharge';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('coins')
                    ->label('Coins to Purchase')
                    ->numeric()
                    ->required()
                    ->min(1),
                Forms\Components\TextInput::make('amount')
                    ->label('Amount to Pay (₹)')
                    ->numeric()
                    ->required()
                    ->min(1),
                Forms\Components\TextInput::make('utr')
                    ->label('UTR / Transaction Reference')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function processForm(array $data): void
    {
        $vendor = Auth::user()->vendor;

        CoinRechargeRequest::create([
            'vendor_id' => $vendor->id,
            'coins_requested' => (int) $data['coins'],
            'amount_paid' => (float) $data['amount'],
            'utr' => $data['utr'],
            'status' => 'pending',
        ]);

        Notification::make()
            ->title('Recharge request submitted')
            ->body('Your coin recharge request has been submitted and is awaiting platform approval.')
            ->success()
            ->send();

        $this->redirect('/admin');
    }
}

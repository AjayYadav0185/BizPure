<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JarDisputeResource\Pages;
use App\Filament\Resources\JarDisputeResource\RelationManagers;
use App\Models\Customer;
use App\Models\JarDispute;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JarDisputeResource extends Resource
{
    protected static ?string $model = JarDispute::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat';

    protected static ?string $navigationLabel = 'Jar Disputes';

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
                Forms\Components\TextInput::make('customer_claimed_count')->label('Customer Claimed Count')->numeric()->required(),
                Forms\Components\TextInput::make('system_count')->label('System Count')->numeric()->disabled()->dehydrated(false),
                Forms\Components\Select::make('status')
                    ->options(['open' => 'Open', 'resolved' => 'Resolved'])
                    ->required(),
                Forms\Components\Textarea::make('resolution_notes')->label('Resolution Notes'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('customer_claimed_count')->label('Claimed')->sortable(),
                Tables\Columns\TextColumn::make('system_count')->label('System')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['open' => 'Open', 'resolved' => 'Resolved']),
            ])
            ->actions([
                Tables\Actions\Action::make('resolve')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('actual_count')->label('Actual Jars Found')->numeric()->required(),
                        Forms\Components\Textarea::make('resolution_notes')->label('Resolution Notes')->required(),
                    ])
                    ->action(function (array $data, JarDispute $record) {
                        $record->update([
                            'status' => 'resolved',
                            'resolution_notes' => $data['resolution_notes'],
                            'resolved_at' => now(),
                        ]);
                        $customer = $record->customer;
                        $difference = (int) $data['actual_count'] - (int) $record->customer_claimed_count;
                        $newBalance = max(0, (int) $customer->pending_empty_jars + $difference);
                        $customer->update(['pending_empty_jars' => $newBalance]);
                        \App\Models\JarLedger::create([
                            'vendor_id' => $record->vendor_id,
                            'customer_id' => $customer->id,
                            'type' => 'dispute_resolved',
                            'quantity' => $difference,
                            'balance_after' => $newBalance,
                            'reference_type' => 'jar_dispute',
                            'reference_id' => $record->id,
                        ]);
                        Notification::make()->title('Dispute resolved')->success()->send();
                    })
                    ->visible(fn (JarDispute $record): bool => $record->status === 'open'),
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
            'index' => Pages\ListJarDisputes::route('/'),
            'create' => Pages\CreateJarDispute::route('/create'),
            'edit' => Pages\EditJarDispute::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('vendor_id', auth()->user()?->vendor_id);
    }
}

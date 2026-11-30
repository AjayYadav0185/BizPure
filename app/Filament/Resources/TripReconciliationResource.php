<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TripReconciliationResource\Pages;
use App\Filament\Resources\TripReconciliationResource\RelationManagers;
use App\Models\TripReconciliation;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TripReconciliationResource extends Resource
{
    protected static ?string $model = TripReconciliation::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Trip Reconciliation';

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('Delivery Boy')
                    ->relationship('user', 'name')
                    ->options(fn () => User::where('vendor_id', auth()->user()?->vendor_id)->where('role', 'delivery_boy')->pluck('name', 'id'))
                    ->required(),
                Forms\Components\DatePicker::make('date')->required()->today(),
                Forms\Components\TextInput::make('load_out_full_jars')->label('Load Out (Full Jars)')->numeric()->required()->default(0),
                Forms\Components\TextInput::make('load_in_empty_jars')->label('Load In (Empty Jars)')->numeric()->default(0),
                Forms\Components\TextInput::make('load_in_unsold_full_jars')->label('Load In (Unsold Full Jars)')->numeric()->default(0),
                Forms\Components\TextInput::make('cash_in_hand')->label('Cash in Hand (₹)')->numeric()->prefix('₹')->default(0),
                Forms\Components\Select::make('status')
                    ->options(['open' => 'Open', 'closed' => 'Closed', 'approved' => 'Approved'])
                    ->default('open'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')->label('Delivery Boy')->searchable(),
                Tables\Columns\TextColumn::make('date')->label('Date')->date()->sortable(),
                Tables\Columns\TextColumn::make('load_out_full_jars')->label('Load Out')->sortable(),
                Tables\Columns\TextColumn::make('load_in_empty_jars')->label('Empty Back')->sortable(),
                Tables\Columns\TextColumn::make('load_in_unsold_full_jars')->label('Unsold Full')->sortable(),
                Tables\Columns\TextColumn::make('cash_in_hand')->money('INR')->label('Cash (₹)'),
                Tables\Columns\TextColumn::make('shortage_jars')->label('Missing Jars')->sortable(),
                Tables\Columns\TextColumn::make('shortage_cash')->money('INR')->label('Missing Cash'),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['open' => 'Open', 'closed' => 'Closed', 'approved' => 'Approved']),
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
            'index' => Pages\ListTripReconciliations::route('/'),
            'create' => Pages\CreateTripReconciliation::route('/create'),
            'edit' => Pages\EditTripReconciliation::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('vendor_id', auth()->user()?->vendor_id);
    }
}

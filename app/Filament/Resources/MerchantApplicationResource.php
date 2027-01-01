<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MerchantApplicationResource\Pages;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class MerchantApplicationResource extends Resource
{
    protected static ?string $model = MerchantApplication::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static string|UnitEnum|null $navigationGroup = 'Operasional';
    protected static ?string $navigationLabel = 'Verifikasi Mitra UMKM';
    protected static bool $shouldRegisterNavigation = false; // dibuka lewat tab di Mitra & Menu Makanan
    protected static ?string $modelLabel = 'Pengajuan Mitra';
    protected static ?string $pluralModelLabel = 'Pengajuan Mitra';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('logo')->label('Logo')->disk('public')->circular(),
                TextColumn::make('store_name')->label('Nama toko')->searchable()->sortable(),
                TextColumn::make('owner_name')->label('Pemilik')->searchable(),
                TextColumn::make('phone')->label('WhatsApp')->copyable(),
                TextColumn::make('address')->label('Alamat')->limit(45)->wrap(),
                TextColumn::make('description')->label('Deskripsi usaha')->limit(55)->wrap(),
                ImageColumn::make('cover_image')->label('Cover')->disk('public')->square(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (string $state) => match ($state) {
                    'pending' => 'Menunggu', 'revision' => 'Perlu revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', default => $state,
                })->color(fn (string $state) => match ($state) { 'pending' => 'warning', 'revision' => 'info', 'approved' => 'success', 'rejected' => 'danger', default => 'gray' }),
                TextColumn::make('created_at')->label('Tanggal pengajuan')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'pending' => 'Menunggu verifikasi', 'revision' => 'Perlu revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
                ]),
            ])
            ->recordActions([
                Action::make('detail')->label('Detail')->icon('heroicon-o-eye')->color('gray')
                    ->modalHeading(fn (MerchantApplication $record) => 'Detail pengajuan: '.$record->store_name)
                    ->modalContent(fn (MerchantApplication $record) => view('filament.merchant-application-detail', ['record' => $record]))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
                Action::make('approve')->label('Setujui')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (MerchantApplication $record) => in_array($record->status, ['pending', 'revision'], true))
                    ->form([Textarea::make('admin_note')->label('Catatan Admin')->default('Pengajuan disetujui.')->required()->maxLength(2000)])
                    ->requiresConfirmation()
                    ->action(function (MerchantApplication $record, array $data): void {
                        DB::transaction(function () use ($record, $data) {
                            $record->update(['status' => 'approved', 'admin_note' => $data['admin_note'], 'reviewed_at' => now(), 'reviewed_by' => auth()->id()]);
                            $merchant = Merchant::firstOrNew(['user_id' => $record->user_id]);
                            $merchant->fill([
                                'name' => $record->store_name, 'owner_name' => $record->owner_name,
                                'phone' => $record->phone, 'address' => $record->address,
                                'description' => $record->description, 'latitude' => $record->latitude,
                                'longitude' => $record->longitude, 'image' => $record->logo,
                                'cover_image' => $record->cover_image, 'is_active' => true,
                            ])->save();
                            $record->user()->update(['role' => 'merchant', 'is_active' => true]);
                        });
                        Notification::make()->title('Mitra berhasil disetujui dan akun diaktifkan.')->success()->send();
                    }),
                Action::make('revision')->label('Minta revisi')->icon('heroicon-o-pencil-square')->color('warning')
                    ->visible(fn (MerchantApplication $record) => in_array($record->status, ['pending', 'revision'], true))
                    ->form([Textarea::make('admin_note')->label('Catatan revisi')->required()->maxLength(2000)])
                    ->action(fn (MerchantApplication $record, array $data) => $record->update(['status' => 'revision', 'admin_note' => $data['admin_note'], 'reviewed_at' => now(), 'reviewed_by' => auth()->id()])),
                Action::make('reject')->label('Tolak')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (MerchantApplication $record) => in_array($record->status, ['pending', 'revision'], true))
                    ->form([Textarea::make('admin_note')->label('Alasan penolakan')->required()->maxLength(2000)])
                    ->requiresConfirmation()
                    ->action(fn (MerchantApplication $record, array $data) => $record->update(['status' => 'rejected', 'admin_note' => $data['admin_note'], 'reviewed_at' => now(), 'reviewed_by' => auth()->id()])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMerchantApplications::route('/')];
    }
}

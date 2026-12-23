<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

// Unread contact-form messages. Always rendered, even when empty, so polling
// can bring in a new message while the dashboard stays open.
class UnreadMessagesWidget extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Mesaje noi / Новые сообщения')
            ->query(fn () => ContactMessage::query()->where('is_read', false)->latest())
            ->poll('30s')
            ->columns([
                TextColumn::make('name')
                    ->label('Nume / Имя')
                    ->weight('bold'),
                TextColumn::make('message')
                    ->label('Mesaj / Сообщение')
                    ->limit(80)
                    ->wrap(),
                TextColumn::make('created_at')
                    ->label('Primit la / Получено')
                    ->dateTime('d.m.Y H:i'),
            ])
            // Opening the message marks it as read, which removes it from here.
            ->recordUrl(fn (ContactMessage $record) => ContactMessageResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Niciun mesaj nou / Нет новых сообщений')
            ->emptyStateIcon(Heroicon::CheckCircle)
            ->paginated([5])
            ->defaultPaginationPageOption(5);
    }
}

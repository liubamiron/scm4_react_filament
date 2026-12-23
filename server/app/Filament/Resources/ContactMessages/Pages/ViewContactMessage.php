<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    // Opening a message is what "reads" it — no separate button needed.
    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (! $this->getRecord()->is_read) {
            $this->getRecord()->update(['is_read' => true]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->replyAction(),
            $this->markAnsweredAction(),
            DeleteAction::make(),
        ];
    }

    private function replyAction(): Action
    {
        return Action::make('reply')
            ->label('Răspunde')
            ->icon(Heroicon::PaperAirplane)
            ->visible(fn (ContactMessage $record) => $record->replied_at === null)
            ->modalHeading(fn (ContactMessage $record) => 'Răspuns către '.$record->email)
            ->modalSubmitActionLabel('Trimite')
            ->schema([
                TextInput::make('subject')
                    ->label('Subiect')
                    ->default('Răspuns la mesajul dumneavoastră – IMSP SCM Nr.4')
                    ->required()
                    ->maxLength(150),
                Textarea::make('reply')
                    ->label('Răspuns')
                    ->helperText('Nu includeți date medicale: e-mailul nu este un canal protejat.')
                    ->rows(10)
                    ->required()
                    ->maxLength(5000),
            ])
            ->action(function (array $data, ContactMessage $record, Action $action): void {
                // The log mailer "succeeds" without delivering anything.
                if (app()->isProduction() && config('mail.default') === 'log') {
                    $this->replyFailed('Serverul de e-mail nu este configurat (MAIL_MAILER).');
                    $action->halt();
                }

                try {
                    // The row lock keeps two admins from answering at the same time.
                    $sent = DB::transaction(function () use ($data, $record): bool {
                        $message = ContactMessage::lockForUpdate()->findOrFail($record->getKey());

                        if ($message->replied_at !== null) {
                            return false;
                        }

                        $message->update([
                            'reply' => $data['reply'],
                            'replied_at' => now(),
                            'replied_by' => auth()->id(),
                        ]);

                        // Last, so a delivery error rolls the reply back.
                        Mail::to($message->email)->send(new ContactReplyMail($data['subject'], $data['reply']));

                        return true;
                    });
                } catch (Throwable $e) {
                    report($e);
                    $this->replyFailed('Verificați setările serverului de e-mail și încercați din nou.');
                    $action->halt();
                }

                $record->refresh();

                $sent
                    ? Notification::make()->success()->title('Răspunsul a fost trimis')->send()
                    : Notification::make()->warning()->title('Un alt administrator a răspuns deja')->send();
            });
    }

    // For messages answered by phone or from someone's own mail program.
    private function markAnsweredAction(): Action
    {
        return Action::make('markAnswered')
            ->label('Marchează ca răspuns')
            ->icon(Heroicon::Check)
            ->color('gray')
            ->visible(fn (ContactMessage $record) => $record->replied_at === null)
            ->requiresConfirmation()
            ->modalDescription('Nu se trimite niciun e-mail. Folosiți dacă ați răspuns deja prin telefon sau din altă poștă.')
            ->action(function (ContactMessage $record): void {
                // Conditional, so it never overwrites a reply another admin just sent.
                $marked = ContactMessage::unanswered()->find($record->getKey())
                    ?->update(['replied_at' => now(), 'replied_by' => auth()->id()]);
                $record->refresh();

                $marked
                    ? Notification::make()->success()->title('Mesajul a fost marcat ca răspuns')->send()
                    : Notification::make()->warning()->title('Un alt administrator a răspuns deja')->send();
            });
    }

    private function replyFailed(string $reason): void
    {
        Notification::make()->danger()->title('Răspunsul nu a fost trimis')->body($reason)->send();
    }
}

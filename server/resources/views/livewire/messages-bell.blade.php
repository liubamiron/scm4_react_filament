@use('App\Filament\Resources\ContactMessages\ContactMessageResource')
@use('Filament\Support\Icons\Heroicon')

{{-- No custom Tailwind theme in this panel: only Filament components and inline styles. --}}
<div wire:poll.30s>
    <x-filament::dropdown placement="bottom-end" width="sm" teleport>
        <x-slot name="trigger">
            <x-filament::icon-button
                :badge="$count ?: null"
                badge-color="danger"
                color="gray"
                :icon="Heroicon::OutlinedBell"
                icon-size="lg"
                label="Mesaje fără răspuns / Сообщения без ответа"
            />
        </x-slot>

        <x-filament::dropdown.header :icon="$count ? Heroicon::OutlinedEnvelope : Heroicon::OutlinedCheckCircle">
            {{ $count ? 'Mesaje fără răspuns / Сообщения без ответа' : 'Toate mesajele au răspuns / На все сообщения ответили' }}
        </x-filament::dropdown.header>

        <x-filament::dropdown.list>
            @foreach ($messages as $message)
                <x-filament::dropdown.list.item
                    tag="a"
                    :href="ContactMessageResource::getUrl('view', ['record' => $message])"
                    wire:key="message-{{ $message->id }}"
                >
                    <strong>{{ $message->name }}</strong>
                    <small style="opacity:.6">· {{ $message->created_at->format('d.m.Y H:i') }}</small>
                    <div style="overflow:hidden;text-overflow:ellipsis;opacity:.75">{{ Str::limit($message->message, 60) }}</div>
                </x-filament::dropdown.list.item>
            @endforeach

            <x-filament::dropdown.list.item tag="a" :href="ContactMessageResource::getUrl('index')" :icon="Heroicon::OutlinedInbox">
                Toate mesajele / Все сообщения
            </x-filament::dropdown.list.item>
        </x-filament::dropdown.list>
    </x-filament::dropdown>
</div>

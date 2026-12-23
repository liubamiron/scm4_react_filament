<?php

namespace Tests\Feature;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Mail\ContactReplyMail;
use App\Mail\NewContactMessageMail;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ContactMessageMailTest extends TestCase
{
    use RefreshDatabase;

    private function message(): ContactMessage
    {
        return ContactMessage::create(['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Detalii private']);
    }

    private function submit(array $extra = [])
    {
        return $this->postJson('/api/contact-messages', $extra + [
            'name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Detalii private',
            'started_at' => now()->subMinute()->getTimestampMs(),
        ]);
    }

    public function test_admin_reply_is_sent_and_saved(): void
    {
        Mail::fake();
        $admin = User::factory()->create()->assignRole(User::ROLE_ADMIN);
        $this->actingAs($admin);
        $message = $this->message();

        Livewire::test(ViewContactMessage::class, ['record' => $message->id])
            ->callAction('reply', ['subject' => 'Re', 'reply' => "Bună & <salut>\nLinia 2"])
            ->assertHasNoActionErrors()
            ->assertActionHidden('reply')
            ->assertSee('Linia 2');

        Mail::assertSent(ContactReplyMail::class, function (ContactReplyMail $mail) {
            $mail->assertSeeInText('Bună & <salut>');

            return $mail->hasTo('ana@example.com') && $mail->hasSubject('Re');
        });
        $message->refresh();
        $this->assertSame($admin->id, $message->replied_by);
        $this->assertNotNull($message->replied_at);

        Livewire::test(ListContactMessages::class)
            ->filterTable('replied_at', false)
            ->assertCanNotSeeTableRecords([$message]);
    }

    public function test_failed_delivery_does_not_save_the_reply(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(User::ROLE_ADMIN));
        $message = $this->message();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));

        Livewire::test(ViewContactMessage::class, ['record' => $message->id])
            ->callAction('reply', ['subject' => 'Re', 'reply' => 'Text'])
            ->assertNotified('Răspunsul nu a fost trimis');

        $this->assertNull($message->refresh()->replied_at);
    }

    public function test_staff_are_alerted_without_message_content(): void
    {
        Mail::fake();
        config(['mail.contact_notify' => ['staff@example.com']]);

        $this->submit()->assertCreated();

        Mail::assertSent(NewContactMessageMail::class, function (NewContactMessageMail $mail) {
            $mail->assertSeeInText('/admin/contact-messages/');
            $mail->assertDontSeeInText('Detalii private');

            return $mail->hasTo('staff@example.com');
        });
    }

    public function test_no_alert_for_bots_and_mail_failure_does_not_break_the_form(): void
    {
        Mail::fake();
        config(['mail.contact_notify' => ['staff@example.com']]);
        $this->submit(['website' => 'spam'])->assertCreated();
        Mail::assertNothingSent();

        Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));
        $this->submit()->assertCreated();
        $this->assertSame(1, ContactMessage::count());
    }
}

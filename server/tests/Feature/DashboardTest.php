<?php

namespace Tests\Feature;

use App\Filament\Widgets\MedicalDaysWidget;
use App\Filament\Widgets\PendingEventsWidget;
use App\Filament\Widgets\SiteStatsOverview;
use App\Filament\Widgets\UnreadMessagesWidget;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\User;
use App\Support\MedicalDays;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_with_widgets_renders(): void
    {
        $admin = User::factory()->create()->assignRole(User::ROLE_ADMIN);
        $this->actingAs($admin);

        Event::create([
            'slug' => 'pending', 'title_ro' => 'Pending', 'description_ro' => 'd', 'content_ro' => 'c',
            'date' => today()->addWeek()->toDateString(), 'is_published' => false,
        ])->update(['title_ro' => 'Pending edited']);

        $this->get('/admin')->assertOk();
        $this->get('/admin/events')->assertOk();

        // Widgets are lazy-loaded, so render each one on its own.
        Livewire::test(SiteStatsOverview::class)->assertOk();
        Livewire::test(PendingEventsWidget::class)->assertSee('Pending edited');
        Livewire::test(MedicalDaysWidget::class)->assertSee('Zile importante în medicină');
    }

    public function test_unread_messages_widget_lists_only_unread(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(User::ROLE_ADMIN));

        $unread = ContactMessage::create(['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Salut']);
        $read = ContactMessage::create(['name' => 'Ion', 'email' => 'ion@example.com', 'message' => 'Citit', 'is_read' => true]);

        Livewire::test(UnreadMessagesWidget::class)
            ->assertCanSeeTableRecords([$unread])
            ->assertCanNotSeeTableRecords([$read]);

        $this->get("/admin/contact-messages/{$unread->id}")->assertOk();

        Livewire::test(UnreadMessagesWidget::class)->assertCanNotSeeTableRecords([$unread]);
    }

    public function test_medical_days_resolve_relative_dates_and_wrap_year(): void
    {
        $day = MedicalDays::forYear(2026)->firstWhere('national', true);
        $this->assertSame('2026-10-18', $day['on']->toDateString()); // 3rd Sunday of Oct

        $upcoming = MedicalDays::upcoming(CarbonImmutable::parse('2026-12-15'), 2);
        $this->assertSame('2027-02-04', $upcoming[0]['on']->toDateString());
    }
}

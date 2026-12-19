<?php

namespace Tests\Feature;

use Livewire\Livewire;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    public function test_renders_events_and_navigates_months(): void
    {
        app()->setLocale('en');

        Livewire::test('calendar', [
            'initialDate' => '2024-01-15',
            'events' => [[
                'title' => 'Developer Meetup',
                'date' => '2024-01-20',
                'start' => '2024-01-20 10:00',
                'end' => '2024-01-20 11:00',
                'color' => '#0369a1',
                'background' => '#e0f2fe',
            ]],
        ])
            ->assertSee('January 2024')
            ->assertSee('Developer Meetup')
            ->call('nextPeriod')
            ->assertSet('date', '2024-02-15')
            ->call('previousPeriod')
            ->assertSet('date', '2024-01-15');
    }

    public function test_dispatches_day_and_event_clicks(): void
    {
        $event = [
            'title' => 'Meeting',
            'date' => '2024-01-03',
            'start' => '2024-01-03 10:00',
            'end' => '2024-01-03 11:00',
        ];

        $component = Livewire::test('calendar', [
            'initialDate' => '2024-01-01',
            'events' => [$event],
        ]);

        $component
            ->call('selectDay', '2024-01-05')
            ->assertDispatched('calendar-day-click', fn ($name, $params) => $params['date'] === '2024-01-05')
            ->call('selectEvent', 0)
            ->assertDispatched('calendar-event-click', fn ($name, $params) => $params['selectedEvent'] === $event);
    }

    public function test_changes_to_week_and_day_views(): void
    {
        Livewire::test('calendar', ['initialDate' => '2024-01-15'])
            ->call('setView', 'week')
            ->assertSet('view', 'week')
            ->call('setView', 'day')
            ->assertSet('view', 'day')
            ->assertSee('January');
    }

    public function test_changing_year_updates_calendar_and_events_in_each_view(): void
    {
        app()->setLocale('en');

        $calendar = Livewire::test('calendar', [
            'initialDate' => '2024-01-15',
            'events' => [
                ['title' => 'Old event', 'date' => '2024-01-15'],
                ['title' => 'New event', 'date' => '2025-01-15'],
            ],
        ]);

        $calendar->set('year', '2025')
            ->assertSet('date', '2025-01-15')
            ->assertSee('January 2025')
            ->assertSee('New event')
            ->assertDontSee('Old event')
            ->call('setView', 'week')
            ->assertSee('New event')
            ->call('setView', 'day')
            ->assertSee('New event');
    }

    public function test_changing_from_a_leap_year_keeps_the_date_in_february(): void
    {
        Livewire::test('calendar', ['initialDate' => '2024-02-29'])
            ->set('year', '2025')
            ->assertSet('date', '2025-02-28');
    }

    public function test_year_can_be_changed_in_week_and_day_views(): void
    {
        foreach (['week', 'day'] as $view) {
            Livewire::test('calendar', [
                'initialDate' => '2024-01-15',
                'view' => $view,
                'events' => [['title' => 'New event', 'date' => '2025-01-15']],
            ])
                ->set('year', '2025')
                ->assertSet('date', '2025-01-15')
                ->assertSee('New event');
        }
    }

    public function test_invalid_year_does_not_change_the_calendar(): void
    {
        foreach (['', '12', '0000', '10000', 'abcd'] as $year) {
            Livewire::test('calendar', ['initialDate' => '2024-01-15'])
                ->set('year', $year)
                ->assertHasErrors('year')
                ->assertSet('date', '2024-01-15')
                ->set('year', '2025')
                ->assertHasNoErrors('year')
                ->assertSet('date', '2025-01-15');
        }
    }

    public function test_year_input_stays_in_sync_when_navigating_and_returning_to_today(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 1)->startOfDay());

        Livewire::test('calendar', ['initialDate' => '2024-12-15'])
            ->assertSet('year', '2024')
            ->call('nextPeriod')
            ->assertSet('year', '2025')
            ->call('previousPeriod')
            ->assertSet('year', '2024')
            ->call('today')
            ->assertSet('year', '2026');
    }
}

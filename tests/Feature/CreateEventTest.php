<?php

namespace Tests\Feature;

use App\Event;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CreateEventTest extends TestCase
{
    use DatabaseMigrations;

    #[Test]
    public function a_guest_can_not_create_event(): void
    {

        $this->withExceptionHandling();

        $this->get('/add')
            ->assertRedirect('/login');

    }

    #[Test]
    public function a_guest_user_cannot_create_events_with_post(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->withoutExceptionHandling();

        $this->expectException(AuthenticationException::class);

        $event = \App\Event::factory()->make();
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '1';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 3';
        $event->privacy = true;

        $event->language = 'nl';

        $this->post('/events', $event->toArray());

    }

    #[Test]
    public function an_authenticated_user_can_create_events(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->withoutExceptionHandling();
        $this->signIn();

        $event = \App\Event::factory()->make();
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '1';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 3';
        $event->privacy = true;

        $event->language = 'nl';

        $this->post('/events', $event->toArray());

        $event = Event::where('title', $event->title)->first();

        $this->get($event->path())->assertSee($event->title);
        $this->get($event->path())->assertSee('tag:foo');
        $this->get($event->path())->assertSee('tag:bar');
        $this->get($event->path())->assertSee($event->codeweek_for_all_participation_code);
        $this->get($event->path())->assertSee('Dutch');
    }

    #[Test]
    public function an_authenticated_user_cannot_create_event_without_existing_audience(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->withoutExceptionHandling();
        $this->signIn();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The audience is invalid');

        $event = \App\Event::factory()->make();
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '1';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 33';
        $event->privacy = true;

        $event->language = 'nl';

        $this->post('/events', $event->toArray());

    }

    #[Test]
    public function an_authenticated_user_cannot_create_event_without_existing_theme(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->withoutExceptionHandling();
        $this->signIn();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The theme is invalid');

        $event = \App\Event::factory()->make();
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '111';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 3';
        $event->privacy = true;

        $event->language = 'nl';

        $this->post('/events', $event->toArray());

    }

    #[Test]
    public function an_authenticated_user_cannot_create_event_without_existing_language(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->withoutExceptionHandling();
        $this->signIn();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected language.0 is invalid');

        $event = \App\Event::factory()->make();
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '1';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 3';
        $event->privacy = true;

        $event->language = 'something bad';

        $this->post('/events', $event->toArray());

    }

    #[Test]
    public function address_should_be_stored_in_user_address_book(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->withoutExceptionHandling();
        $this->signIn();

        $event = \App\Event::factory()->make();
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '1';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 3';
        $event->privacy = true;

        $event->language = 'nl';
        $this->assertCount(0, auth()->user()->locations);

        $this->post('/events', $event->toArray());

        $this->assertCount(1, auth()->user()->fresh()->locations);
    }

    #[Test]
    public function an_authenticated_user_can_create_events_with_existing_codeweek4all_code(): void
    {
        $this->signIn();

        $event = \App\Event::factory()->make();
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '1';

        $event->audience = '2, 3';

        $event->privacy = true;

        $event->codeweek_for_all_participation_code = 'my_custom_code';

        $this->post('/events', $event->toArray());

        $event = Event::where('title', $event->title)->first();

        $this->get($event->path())->assertSee($event->title);

        $this->get($event->path())->assertSee('my_custom_code');
    }

    #[Test]
    public function event_should_have_a_title(): void
    {
        $this->publishEvent(['title' => null])->assertSessionHasErrors('title');

    }

    #[Test]
    public function event_should_have_a_description(): void
    {
        $this->publishEvent(['description' => null])->assertSessionHasErrors('description');

    }

    #[Test]
    public function event_rejects_reserved_test_email_domains(): void
    {
        $this->publishEvent(['user_email' => 'cwprobe@cwprobe.invalid'])
            ->assertSessionHasErrors('user_email');
    }

    #[Test]
    public function event_rejects_cwprobe_gmail_addresses(): void
    {
        $this->publishEvent(['user_email' => 'cwprobe.intake154639@gmail.com'])
            ->assertSessionHasErrors('user_email');
    }

    #[Test]
    public function event_rejects_security_probe_titles(): void
    {
        $this->publishEvent(['title' => 'CW Probe PathTraversal PATCH'])
            ->assertSessionHasErrors('title');
    }

    #[Test]
    public function event_should_get_valid_slug(): void
    {
        $this->withExceptionHandling();
        $this->signIn();

        $event = \App\Event::factory()->make(['title' => '-----']);
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '1';

        $event->audience = '2, 3';

        $event->privacy = true;

        $response = $this->post('/events', $event->toArray());

        $response->assertStatus(503);
    }

    #[Test]
    public function ambassadors_should_be_notified(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->signIn();

        Mail::fake();

        $belgium = \App\Country::factory()->create(['iso' => 'BE']);
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $ambassador_be = \App\User::factory()->create(['country_iso' => $belgium->iso])->assignRole('ambassador');

        $event = \App\Event::factory()->make();

        $event->country_iso = $belgium->iso;
        $event->theme = '1';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 3';
        $event->privacy = true;

        $this->post('/events', $event->toArray());

        Mail::assertQueued(\App\Mail\EventCreated::class, 1);

    }

    #[Test]
    public function event_can_be_linked_to_leading_teacher(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->seed('LeadingTeacherRoleSeeder');
        $this->signIn();

        Mail::fake();

        $belgium = \App\Country::factory()->create(['iso' => 'BE']);
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $ambassador_be = \App\User::factory()->create(['country_iso' => $belgium->iso])->assignRole('ambassador');
        $leading_teacher = \App\User::factory()->create(['country_iso' => $belgium->iso, 'tag' => 'my-tag'])->assignRole('leading teacher');

        $this->assertCount(0, $leading_teacher->taggedActivities);
        $event = \App\Event::factory()->make();

        $event->country_iso = $belgium->iso;
        $event->theme = '1';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 3';
        $event->privacy = true;
        $event->leading_teacher_tag = 'my-tag';

        $response = $this->post('/events', $event->toArray());

        $this->assertCount(1, $leading_teacher->fresh()->taggedActivities);

    }

    #[Test]
    public function an_authenticated_user_can_create_events_without_geoposition(): void
    {
        Mail::fake();
        $this->seed('RolesAndPermissionsSeeder');
        $this->withoutExceptionHandling();
        $this->signIn();

        $event = \App\Event::factory()->make();
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event->theme = '1';
        $event->tags = 'tag:foo,tag:bar';
        $event->audience = '2, 3';
        $event->privacy = true;
        $event->geoposition = null;
        $event->language = 'nl';

        $this->post('/events', $event->toArray());

        $event = Event::where('title', $event->title)->first();

        $this->get($event->path())->assertSee($event->title);
        $this->get($event->path())->assertSee('tag:foo');
        $this->get($event->path())->assertSee('tag:bar');
        $this->get($event->path())->assertSee($event->codeweek_for_all_participation_code);
        $this->get($event->path())->assertSee('Dutch');
    }

    #[Test]
    public function swedish_language_alias_can_be_published_for_an_in_person_activity(): void
    {
        $this->seed('RolesAndPermissionsSeeder');
        $this->seed('LeadingTeacherRoleSeeder');
        $this->signIn();
        auth()->user()->forceFill(['consent_given_at' => now()])->save();

        $page = $this->get('/add');
        $page->assertOk();
        $page->assertSee('&quot;sv&quot;:&quot;Swedish&quot;', false);
        $page->assertDontSee('&quot;se&quot;:', false);

        \App\Country::factory()->create([
            'iso' => 'SE',
            'name' => 'Sweden',
            'latitude' => 62.1984,
            'longitude' => 14.8961,
        ]);
        \App\Audience::factory()->count(3)->create();
        \App\Theme::factory()->count(3)->create();

        $event = \App\Event::factory()->make();
        $event->title = 'First LEGO League Finals 2026';
        $event->description = 'Scandinavian First LEGO League final in Lund.';
        $event->theme = '1';
        $event->audience = '2, 3';
        $event->privacy = true;
        $event->language = ['en', 'se', 'da'];
        $event->activity_type = 'open-in-person';
        $event->activity_format = 'competition';
        $event->duration = 'over-4';
        $event->location = 'The Loop, Rydbergs Torg 11, 224 84, Lund, SWE';
        $event->geoposition = '55.7304,13.2436';
        $event->country_iso = 'SE';
        $event->organizer = 'First LEGO League';
        $event->organizer_type = 'non profit';
        $event->ages = '6-9,10-12,13-15,16-18,19-25';
        $event->participants_count = 1300;
        $event->males_count = 725;
        $event->females_count = 575;
        $event->other_count = null;
        $event->is_extracurricular_event = false;
        $event->is_use_resource = false;
        $event->start_date = '2026-11-27 14:00:00';
        $event->end_date = '2026-11-28 17:30:00';
        $event->event_url = 'https://hjernekraft.org/se/skandinavisk-final-2026';
        $event->contact_person = 'mariann@firstscandinavia.org';
        $event->user_email = 'info@ecwt.eu';

        $response = $this->postJson('/events', $event->toArray());

        $response->assertCreated();

        $stored = Event::where('title', 'First LEGO League Finals 2026')->first();
        $this->assertNotNull($stored);
        $this->assertSame('en,sv,da', $stored->getRawOriginal('language'));
        $this->assertSame('55.7304,13.2436', $stored->geoposition);
        $this->assertSame('SE', $stored->country_iso);
        $this->assertSame('The Loop, Rydbergs Torg 11, 224 84, Lund, SWE', $stored->location);

        $options = Event::activityLanguageOptions();
        $this->assertArrayHasKey('sv', $options);
        $this->assertArrayNotHasKey('se', $options);
    }

    public function publishEvent($overrides = [])
    {
        $this->withExceptionHandling()->signIn();
        $event = \App\Event::factory()->make($overrides);

        return $this->post('/events', $event->toArray());

    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SampleProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_photo_is_stored_as_a_square_served_to_its_owner_and_removed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $contact = $user->contacts()->create(['name' => 'Ada', 'color' => '#6366f1']);

        $this->actingAs($user)->put("/contacts/{$contact->id}", [
            'name' => 'Ada',
            'color' => '#6366f1',
            'photo' => UploadedFile::fake()->image('ada.jpg', 800, 600),
        ])->assertSessionHasNoErrors();

        $path = $contact->refresh()->photo;
        Storage::disk('local')->assertExists($path);
        $this->assertSame([256, 256], array_slice(getimagesizefromstring(Storage::disk('local')->get($path)), 0, 2));

        $this->actingAs($user)->get($contact->photoUrl())->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->actingAs(User::factory()->create())->get($contact->photoUrl())->assertForbidden();

        $this->actingAs($user)->put("/contacts/{$contact->id}", ['name' => 'Ada', 'color' => '#6366f1', 'remove_photo' => '1']);
        $this->assertNull($contact->refresh()->photo);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_users_set_their_own_picture(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/photo', ['photo' => UploadedFile::fake()->image('me.png', 400, 400)])->assertSessionHasNoErrors();
        $path = $user->refresh()->photo;
        Storage::disk('local')->assertExists($path);

        $this->get($user->photoUrl())->assertOk();
        $this->actingAs(User::factory()->create())->get($user->photoUrl())->assertForbidden();

        $this->actingAs($user)->delete('/profile/photo');
        $this->assertNull($user->refresh()->photo);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_photos_travel_in_the_export(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $project = SampleProject::create($owner);
        $contact = $owner->contacts()->firstOrFail();
        $this->actingAs($owner)->put("/contacts/{$contact->id}", [
            'name' => $contact->name,
            'color' => $contact->color,
            'photo' => UploadedFile::fake()->image('photo.png', 300, 300),
        ]);

        $json = $this->actingAs($owner)->get("/projects/{$project->id}/export")->streamedContent();
        $other = User::factory()->create();
        $this->actingAs($other)->post('/projects/import', ['file' => UploadedFile::fake()->createWithContent('board.json', $json)]);

        $copy = $other->contacts()->where('name', $contact->name)->firstOrFail();
        $this->assertNotNull($copy->photo);
        Storage::disk('local')->assertExists($copy->photo);

        $other->delete();
        Storage::disk('local')->assertMissing($copy->photo);
    }
}

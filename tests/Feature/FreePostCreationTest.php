<?php

namespace Tests\Feature;

use App\Filament\Customer\Resources\PostResource\Pages\CreatePost;
use App\Filament\Customer\Resources\PostResource\Pages\EditPost;
use App\Models\Enums\SalaryCurrency;
use App\Models\Enums\SalaryPeriod;
use App\Models\Post;
use App\Models\User;
use Filament\Forms\Components\RichEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FreePostCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_user_can_create_free_post()
    {
        $user = User::factory()->create(['is_free' => true]);

        $this->actingAs($user);

        // Visiting the free route should redirect to the Customer panel create page
        $response = $this->get(route('customer.posts.create.free'));
        $response->assertRedirect(route('filament.customer.resources.posts.create'));

        // Also verify the new /customer/create path redirects to the same place
        $response = $this->get('/customer/create');
        $response->assertRedirect(route('filament.customer.resources.posts.create'));

        // Follow the redirect so the flashed session key is available to the Livewire form.
        $this->get(route('filament.customer.resources.posts.create'));

        // Then creating the post should work as a free post.
        Livewire::test(CreatePost::class)
            ->assertFormFieldExists('full_content', function (RichEditor $field): bool {
                return $field instanceof RichEditor;
            })
            ->fillForm([
                'title' => 'Free job title',
                'content' => 'Short content',
                'full_content' => '<p>Full content</p>',
                'company_name' => 'Example Co',
                'application_email' => 'free-job@example.test',
                'salary_min_amount' => '50.00',
                'salary_max_amount' => '75.50',
                'salary_currency' => SalaryCurrency::CAD->value,
                'salary_period' => SalaryPeriod::Hour->value,
                'user_id' => $user->id,
                'is_free' => true,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('posts', [
            'title' => 'Free job title',
            'user_id' => $user->id,
            'is_free' => true,
            'is_paid' => false,
            'full_content' => '<p>Full content</p>',
            'salary_min_amount' => 5000,
            'salary_max_amount' => 7550,
            'salary_currency' => SalaryCurrency::CAD->value,
            'salary_period' => SalaryPeriod::Hour->value,
        ]);

        $post = Post::query()->where('title', 'Free job title')->firstOrFail();

        $this->assertSame(SalaryCurrency::CAD, $post->salary_currency);
        $this->assertSame(SalaryPeriod::Hour, $post->salary_period);
    }

    public function test_non_free_user_cannot_create_free_post()
    {
        $user = User::factory()->create(['is_free' => false]);

        $this->actingAs($user);

        // Visiting the free route is forbidden for non-free users
        $this->get(route('customer.posts.create.free'))
            ->assertStatus(403);

        // Also ensure the new /customer/create path is forbidden for non-free users
        $this->get('/customer/create')->assertStatus(403);

        // Attempting to create a post with `is_free` flagged directly on the regular create
        // flow should still succeed but the server must strip the `is_free` flag.
        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Attempted free job',
                'content' => 'Short content',
                'company_name' => 'Example Co',
                'application_email' => 'attempted-free@example.test',
                'user_id' => $user->id,
                'is_free' => true, // malicious attempt
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('posts', [
            'title' => 'Attempted free job',
            'is_free' => false,
        ]);
    }

    public function test_free_user_can_save_existing_free_post_without_redirect_error()
    {
        $user = User::factory()->create(['is_free' => true]);
        $post = Post::factory()->create([
            'user_id' => $user->id,
            'title' => 'Original free job title',
            'content' => 'Original short content',
            'is_free' => true,
            'is_paid' => false,
            'is_active' => true,
        ]);

        $this->actingAs($user);

        Livewire::test(EditPost::class, ['record' => $post->id])
            ->fillForm([
                'title' => 'Updated free job title',
                'content' => '<p>Updated short content</p>',
                'full_content' => '<p>Updated full content</p>',
                'company_name' => 'Example Co',
                'application_email' => 'updated-free@example.test',
                'user_id' => $user->id,
                'is_free' => true,
                'is_active' => true,
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('filament.customer.resources.posts.index'));

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated free job title',
            'content' => '<p>Updated short content</p>',
            'full_content' => '<p>Updated full content</p>',
            'is_free' => true,
        ]);
    }

    public function test_free_user_cannot_create_post_with_min_salary_greater_than_max_salary()
    {
        $user = User::factory()->create(['is_free' => true]);

        $this->actingAs($user);
        $this->get(route('customer.posts.create.free'));
        $this->get(route('filament.customer.resources.posts.create'));

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Invalid salary job',
                'content' => 'Short content',
                'company_name' => 'Example Co',
                'application_email' => 'invalid-salary@example.test',
                'salary_min_amount' => '90.00',
                'salary_max_amount' => '50.00',
                'salary_currency' => SalaryCurrency::CAD->value,
                'salary_period' => SalaryPeriod::Hour->value,
                'user_id' => $user->id,
                'is_free' => true,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'salary_min_amount',
                'salary_max_amount',
            ]);

        $this->assertDatabaseMissing('posts', [
            'title' => 'Invalid salary job',
        ]);
    }

    /**
     * Get the value of user
     */
    public function getUser()
    {
        return $this->user;
    }

    /**
     * Set the value of user
     *
     * @return self
     */
    public function setUser($user)
    {
        $this->user = $user;

        return $this;
    }
}

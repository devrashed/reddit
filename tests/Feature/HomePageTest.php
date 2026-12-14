<?php

namespace Tests\Feature;

use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_the_public_homepage_renders_all_required_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Unique Biz Idea')
            ->assertSee('Find Real Problems. Discover Your Next SaaS Opportunity.')
            ->assertSee('Discover real customer pain points')
            ->assertSee('Features')
            ->assertSee('Community Data Discovery')
            ->assertSee('Pain Point Detection')
            ->assertSee('AI-Powered Analysis')
            ->assertSee('Business Opportunity Discovery')
            ->assertSee('SaaS Idea Generation')
            ->assertSee('Research Dashboard')
            ->assertSee('Discover Discussions')
            ->assertSee('Analyze Customer Problems')
            ->assertSee('Discover Business Opportunities')
            ->assertSee('Starter')
            ->assertSee('$29')
            ->assertSee('Lifetime')
            ->assertSee('$99')
            ->assertSee('Choose Starter')
            ->assertSee('Get Lifetime Access')
            ->assertSee('Is payment processed automatically?')
            ->assertSee('manual activation remains available')
            ->assertSee('Privacy Policy')
            ->assertSee('Terms &amp; Conditions', false)
            ->assertSee('Login')
            ->assertSee('View Pricing')
            ->assertDontSee('Get Started')
            ->assertDontSee('Create account');
    }

    public function test_public_navigation_and_footer_links_are_valid(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('register', ['tab' => 'login']).'" class="btn btn-link site-login-link">Login</a>', false)
            ->assertDontSee('href="'.route('login').'" class="btn btn-link site-login-link">Login</a>', false)
            ->assertSee('href="'.route('register', ['plan' => 'starter']).'"', false)
            ->assertDontSee('href="'.route('register').'"', false)
            ->assertDontSee('href="'.route('login').'"', false)
            ->assertDontSee('Admin login')
            ->assertSee('href="'.route('privacy-policy').'"', false)
            ->assertSee('href="'.route('terms-and-conditions').'"', false)
            ->assertSee('href="'.url('/#features').'"', false)
            ->assertSee('href="'.url('/#pricing').'"', false);
    }

    public function test_homepage_includes_desktop_and_mobile_responsive_markers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('name="viewport"', false)
            ->assertSee('content="width=device-width, initial-scale=1"', false)
            ->assertSee('navbar-toggler', false)
            ->assertSee('navbar-expand-lg', false)
            ->assertSee('col-md-6', false)
            ->assertSee('col-lg-5', false);

        $css = file_get_contents(public_path('css/site.css'));

        $this->assertIsString($css);
        $this->assertStringContainsString('@media (max-width: 991.98px)', $css);
        $this->assertStringContainsString('@media (max-width: 575.98px)', $css);
    }

    public function test_privacy_and_terms_pages_render(): void
    {
        $this->get(route('privacy-policy'))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Payment information');

        $this->get(route('terms-and-conditions'))
            ->assertOk()
            ->assertSee('Terms &amp; Conditions', false)
            ->assertSee('AI content');
    }
}

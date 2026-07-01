<?php

namespace Tests\Feature;

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\BusinessConfiguration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BusinessConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_business_configuration_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get(route('settings.business-configuration.edit'));

        $response->assertOk();
        $response->assertSee('Business Configuration', false);
    }

    public function test_manager_cannot_access_business_configuration(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($manager)->get(route('settings.business-configuration.edit'));

        $response->assertForbidden();
    }

    public function test_admin_can_update_business_configuration(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->put(route('settings.business-configuration.update'), [
            'business_name' => 'My Cloth Shop',
            'business_type' => BusinessType::ClothShop->value,
            'currency' => 'PKR',
            'address' => 'Main Bazaar, Karachi',
            'phone' => '0300-1234567',
            'email' => 'shop@example.com',
        ]);

        $response->assertRedirect(route('settings.business-configuration.edit'));
        $this->assertDatabaseHas('business_configurations', [
            'business_name' => 'My Cloth Shop',
            'business_type' => BusinessType::ClothShop->value,
            'currency' => 'PKR',
            'phone' => '0300-1234567',
            'email' => 'shop@example.com',
        ]);
    }

    public function test_business_type_defaults_to_iron_store(): void
    {
        $this->assertSame(BusinessType::IronStore, business_type());
    }

    public function test_business_type_helper_returns_saved_value(): void
    {
        BusinessConfiguration::query()->create([
            'business_name' => 'Test Bakery',
            'business_type' => BusinessType::Bakery,
            'currency' => 'PKR',
        ]);

        $this->assertSame(BusinessType::Bakery, business_type());
        $this->assertSame('Test Bakery', business_configuration()->business_name);
    }

    public function test_admin_can_upload_logo(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        File::ensureDirectoryExists(public_path('images/business'));

        $logo = UploadedFile::fake()->image('shop-logo.png');

        $response = $this->actingAs($admin)->put(route('settings.business-configuration.update'), [
            'business_name' => 'Iron Store',
            'business_type' => BusinessType::IronStore->value,
            'currency' => 'PKR',
            'logo' => $logo,
        ]);

        $response->assertRedirect(route('settings.business-configuration.edit'));

        $configuration = business_configuration()->fresh();
        $this->assertNotNull($configuration->logo);
        $this->assertTrue(is_file(public_path($configuration->logo)));
    }
}

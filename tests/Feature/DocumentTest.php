<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    protected $catId;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Seed Departments
        DB::table('departments')->insert([
            ['id' => 1, 'name' => 'Admin Dept'],
            ['id' => 2, 'name' => 'Manager Dept'],
            ['id' => 3, 'name' => 'Employee Dept'],
        ]);

        // 2. Seed Document Categories - FIXED: Using 'title' instead of 'name'
        $this->catId = DB::table('document_categories')->insertGetId([
            'title' => 'General', 
            'description' => 'Standard category',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // 3. Seed Roles
        Role::firstOrCreate(['name' => 'Customer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'web']);
    }

    #[Test]
    public function user_can_register()
    {
        $this->postJson('/api/v1/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'department_id' => 3
        ])->assertStatus(201);
    }

    #[Test]
    public function user_can_login()
    {
        $user = User::factory()->create(['password' => bcrypt('password')]);
        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password'
        ])->assertStatus(200);
    }

    #[Test]
    public function user_can_logout()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/logout')->assertStatus(200);
    }

    #[Test]
    public function manager_can_upload_document()
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'manager', 'department_id' => 2]);
        $user->assignRole('manager');
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/documents', [
            'title' => 'Manager Report',
            'department_id' => 2,
            'category_id' => $this->catId,
            'access_level' => 'public',
            'file' => UploadedFile::fake()->create('test.pdf', 100)
        ])->assertStatus(201);
    }

    #[Test]
    public function employee_cannot_upload_document()
    {
        $user = User::factory()->create(['role' => 'employee', 'department_id' => 3]);
        $user->assignRole('employee');
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/documents', ['title' => 'Test'])->assertStatus(403);
    }

    #[Test]
    public function user_can_search_documents()
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->assignRole('admin');
        Sanctum::actingAs($user);

        Document::factory()->create([
            'title' => 'Financial Report 2024', 
            'category_id' => $this->catId,
            'uploaded_by' => $user->id,
            'access_level' => 'public',
            'department_id' => 1
        ]);

        $response = $this->getJson('/api/v1/documents?search=Financial');
        $response->assertStatus(200);
        
        // Checking for the string inside your JSON structure
        $response->assertJsonFragment(['title' => 'Financial Report 2024']);
    }

    #[Test]
    public function user_can_filter_documents_by_category()
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->assignRole('admin');
        Sanctum::actingAs($user);

        Document::factory()->create([
            'title' => 'Filtered Doc', 
            'category_id' => $this->catId,
            'uploaded_by' => $user->id,
            'access_level' => 'public',
            'department_id' => 1
        ]);

        $response = $this->getJson('/api/v1/documents?category_id=' . $this->catId);
        $response->assertStatus(200);
        $response->assertJsonFragment(['title' => 'Filtered Doc']);
    }

    #[Test]
    public function admin_can_delete_any_document()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);
        
        $document = Document::factory()->create([
            'category_id' => $this->catId,
            'uploaded_by' => $admin->id,
            'department_id' => 1
        ]);

        $this->deleteJson('/api/v1/documents/' . $document->id)->assertStatus(200);
        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
    }
}
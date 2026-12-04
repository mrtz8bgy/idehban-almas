<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_admin_can_create_department(): void
    {
        $parent = Department::where('code', 'sales')->firstOrFail();

        $this->post(route('admin.departments.store'), [
            'title'    => 'فروش تهران',
            'code'     => 'sales_tehran',
            'parent_id' => $parent->id,
            'is_active' => 1,
        ])->assertRedirect(route('admin.departments.index'));

        $this->assertDatabaseHas('departments', ['code' => 'sales_tehran', 'parent_id' => $parent->id]);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $this->post(route('admin.departments.store'), [
            'title' => 'تکراری',
            'code'  => 'sales',
        ])->assertSessionHasErrors('code');
    }

    public function test_department_with_users_cannot_be_deleted(): void
    {
        $dept = Department::where('code', 'sales')->firstOrFail();
        $user = User::where('mobile', '09120000001')->firstOrFail();
        $user->update(['department_id' => $dept->id]);

        $this->delete(route('admin.departments.destroy', $dept))->assertRedirect();

        $this->assertDatabaseHas('departments', ['id' => $dept->id]);
    }

    public function test_empty_department_can_be_deleted(): void
    {
        $dept = Department::create(['title' => 'تست حذف', 'code' => 'test_delete', 'is_active' => true]);

        $this->delete(route('admin.departments.destroy', $dept))
            ->assertRedirect(route('admin.departments.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($dept);
    }

    public function test_department_tree_renders_nested_children(): void
    {
        $parent = Department::where('code', 'sales')->firstOrFail();
        $child = Department::create(['title' => 'فروش شمال', 'code' => 'sales_north', 'parent_id' => $parent->id, 'is_active' => true]);

        $this->get(route('admin.departments.index'))
            ->assertOk()
            ->assertSee('فروش شمال');
    }
}

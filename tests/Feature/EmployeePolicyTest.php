<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class EmployeePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_employee_records(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = Employee::factory()->create();

        $this->assertTrue($admin->isActive());
        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', Employee::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $employee));
        $this->assertTrue(Gate::forUser($admin)->allows('create', Employee::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $employee));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $employee));
        $this->assertTrue(Gate::forUser($admin)->allows('restore', $employee));
        $this->assertTrue(Gate::forUser($admin)->allows('forceDelete', $employee));
    }

    public function test_employee_can_view_own_profile_but_cannot_manage_employee_records(): void
    {
        $ownEmployee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();
        $user = User::factory()
            ->forEmployee($ownEmployee)
            ->create(['email' => $ownEmployee->email]);

        $this->assertTrue($user->isActive());
        $this->assertTrue(Gate::forUser($user)->allows('view', $ownEmployee));
        $this->assertFalse(Gate::forUser($user)->allows('viewAny', Employee::class));
        $this->assertFalse(Gate::forUser($user)->allows('view', $otherEmployee));
        $this->assertFalse(Gate::forUser($user)->allows('create', Employee::class));
        $this->assertFalse(Gate::forUser($user)->allows('update', $ownEmployee));
        $this->assertFalse(Gate::forUser($user)->allows('update', $otherEmployee));
        $this->assertFalse(Gate::forUser($user)->allows('delete', $otherEmployee));
        $this->assertFalse(Gate::forUser($user)->allows('restore', $otherEmployee));
        $this->assertFalse(Gate::forUser($user)->allows('forceDelete', $otherEmployee));
    }

    public function test_inactive_accounts_are_denied_by_employee_policy(): void
    {
        $employee = Employee::factory()->create();
        $user = User::factory()
            ->forEmployee($employee)
            ->create(['email' => $employee->email]);
        $employee->update(['is_active' => false]);

        $this->assertFalse(Gate::forUser($user)->allows('view', $employee));
    }
}

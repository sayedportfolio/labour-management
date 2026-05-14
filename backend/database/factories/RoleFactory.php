<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Role;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Role>
 */
class RoleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Role::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $roles = ['super_admin', 'company', 'labour'];
        $role = $this->faker->randomElement($roles);

        return [
            'name' => $role,
            'display_name' => ucwords(str_replace('_', ' ', $role)),
            'description' => $this->faker->sentence,
            'permissions' => $this->getPermissionsForRole($role),
            'is_active' => true,
        ];
    }

    /**
     * Get permissions for a specific role.
     */
    private function getPermissionsForRole(string $role): array
    {
        $permissions = [
            'super_admin' => [
                'manage_users',
                'manage_companies',
                'manage_labours',
                'manage_payroll',
                'manage_compliance',
                'manage_settings',
                'view_reports',
                'manage_subscriptions'
            ],
            'company' => [
                'manage_company_profile',
                'manage_labours',
                'manage_attendance',
                'manage_payroll',
                'view_compliance',
                'manage_documents',
                'view_reports'
            ],
            'labour' => [
                'view_profile',
                'update_profile',
                'view_attendance',
                'view_salary',
                'apply_jobs',
                'manage_documents'
            ]
        ];

        return $permissions[$role] ?? [];
    }

    /**
     * Create a role with specific name and permissions
     */
    public function withRole(string $roleName): self
    {
        return $this->state([
            'name' => $roleName,
            'display_name' => ucwords(str_replace('_', ' ', $roleName)),
            'permissions' => $this->getPermissionsForRole($roleName),
        ]);
    }
}

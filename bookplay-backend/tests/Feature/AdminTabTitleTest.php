<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTabTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tab_title_shows_branch_name_for_branch_admin(): void
    {
        $branch = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $branch->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard · PlayBook — PlayBook Sedati</title>', false);
    }

    public function test_tab_title_says_all_branches_for_super_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'super_admin', 'status' => 'active', 'branch_id' => null,
        ]);

        $this->actingAs($admin)
            ->withSession(['admin_active_branch_id' => 0])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard · PlayBook — Semua cabang</title>', false);
    }

    public function test_tab_title_follows_selected_branch_for_super_admin(): void
    {
        $branch = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'super_admin', 'status' => 'active', 'branch_id' => null,
        ]);

        $this->actingAs($admin)
            ->withSession(['admin_active_branch_id' => $branch->id])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard · PlayBook — PlayBook Gedangan</title>', false);
    }
}

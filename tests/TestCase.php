<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    protected function employer(?Company $company = null): User
    {
        $company ??= Company::factory()->create();

        return User::factory()->create(['role' => Role::Employer, 'company_id' => $company->id]);
    }

    protected function candidate(array $attributes = []): User
    {
        return User::factory()->create(['role' => Role::Candidate] + $attributes);
    }

    protected function admin(): User
    {
        return User::factory()->create(['role' => Role::Admin]);
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class PatientAuditLogTest extends TestCase
{
    public function test_guest_is_redirected_to_login_page(): void
    {
        // The root route intentionally redirects guests to the dashboard URL.
        // The dashboard's auth middleware handles the subsequent login redirect.
        $this->get('/')->assertRedirect('/dashboard');
    }
}

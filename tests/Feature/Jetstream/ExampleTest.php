<?php

declare(strict_types=1);

test('the application redirects guests to the login page', function (): void {
    $response = $this->get('/');

    $response->assertRedirect(route('login', absolute: false));
});

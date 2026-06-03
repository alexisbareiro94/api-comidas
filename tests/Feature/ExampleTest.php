<?php

test('the application redirects to the dashboard from root', function () {
    $response = $this->get('/');

    $response->assertRedirect('/dashboard');
});

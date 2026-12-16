<?php

test('the root route redirects guests to login', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});

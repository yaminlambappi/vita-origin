<?php

it('serves the storefront at the site root', function () {
    $this->seed();
    $this->get('/')->assertOk()->assertSee('Vita-Origin');
});

it('redirects guests from the admin dashboard to the login page', function () {
    $this->get('/admin/dashboard')->assertRedirect('/login');
});

it('redirects legacy admin URLs to their new location', function () {
    $this->get('/dashboard')->assertRedirect('/admin/dashboard');
    $this->get('/users/create')->assertRedirect('/admin/users/create');
    $this->get('/admin-console/menus')->assertRedirect('/admin/console/menus');
});

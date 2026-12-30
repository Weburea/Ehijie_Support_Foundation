<?php
/** @var Core\View $this */
$this->extend('layouts/app', ['title' => 'No access']);
echo $this->partial('partials/error-page', [
    'status' => 403,
    'heading' => 'You do not have access to this page',
    'message' => 'Your account does not include this part of the website. If you need it, ask an Owner to change your role.',
]);

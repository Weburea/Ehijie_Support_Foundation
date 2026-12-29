<?php
/** @var Core\View $this */
$this->extend('layouts/app', ['title' => 'Page not found']);
echo $this->partial('partials/error-page', [
    'status' => 404,
    'heading' => 'We could not find that page',
    'message' => 'The address may be mistyped, or the page may have moved.',
]);

<?php
/** @var Core\View $this */
$this->extend('layouts/app', ['title' => 'Back soon']);
echo $this->partial('partials/error-page', [
    'status' => 503,
    'heading' => 'We will be back soon',
    'message' => 'The site is having some planned work done. Please try again shortly.',
]);

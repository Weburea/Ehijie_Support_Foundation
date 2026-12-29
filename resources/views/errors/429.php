<?php
/** @var Core\View $this */
$this->extend('layouts/app', ['title' => 'Too many requests']);
echo $this->partial('partials/error-page', [
    'status' => 429,
    'heading' => 'Please slow down',
    'message' => 'We received too many requests from you in a short time. Please wait a minute and try again.',
]);

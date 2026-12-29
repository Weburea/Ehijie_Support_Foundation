<?php
/** @var Core\View $this */
$this->extend('layouts/app', ['title' => 'Page expired']);
echo $this->partial('partials/error-page', [
    'status' => 419,
    'heading' => 'This page has expired',
    'message' => 'For your safety, forms expire after a while. Please go back, refresh the page and try again.',
]);

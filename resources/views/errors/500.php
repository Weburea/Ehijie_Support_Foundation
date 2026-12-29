<?php
/** @var Core\View $this */
$this->extend('layouts/app', ['title' => 'Something went wrong']);
echo $this->partial('partials/error-page', [
    'status' => 500,
    'heading' => 'Something went wrong on our side',
    'message' => 'Please try again in a few minutes.',
]);

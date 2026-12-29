<?php
/** @var Core\View $this */
/** @var int $status */
$this->extend('layouts/app', ['title' => 'Error']);
echo $this->partial('partials/error-page', [
    'status' => $status,
    'heading' => 'Something went wrong',
    'message' => 'We could not complete that request.',
]);

<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('pages/home', [
            'title' => config('seo.site_name'),
        ]);
    }
}

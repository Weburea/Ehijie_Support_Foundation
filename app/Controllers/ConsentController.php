<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Consent;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Saves the visitor's cookie choice from the banner or the Cookie Policy page,
 * then returns them to the page they were on. Works without JavaScript.
 */
final class ConsentController extends Controller
{
    public function store(Request $request): Response
    {
        [$analytics, $marketing] = match ((string) $request->input('choice', '')) {
            'all' => [true, true],
            'custom' => [$request->input('analytics') === '1', $request->input('marketing') === '1'],
            default => [false, false],
        };

        $back = (string) $request->input('back', '/');
        if (! preg_match('#^/(?!/)[^\s\\\\]*$#', $back)) {
            $back = '/';
        }

        return $this->redirect($back, 303)
            ->withCookie(Consent::COOKIE, Consent::encode($analytics, $marketing, $request), Consent::expires(), $request->isSecure());
    }
}

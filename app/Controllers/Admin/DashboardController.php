<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Event;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\Subscriber;
use Core\Request;
use Core\Response;

final class DashboardController extends AdminController
{
    public function index(Request $request): Response
    {
        $user = $this->user();

        return $this->view('admin/dashboard', [
            'title' => 'Dashboard',
            'user' => $user,
            'counts' => [
                'New messages' => Submission::countNew('contact'),
                'New volunteers' => Submission::countNew('volunteer'),
                'New partners' => Submission::countNew('partner'),
                'New offers to give' => Submission::countNew('give'),
                'Confirmed subscribers' => Subscriber::countConfirmed(),
            ],
            'nextEvent' => Event::next(),
            'placeholders' => $user['role'] === 'owner' ? Setting::placeholders() : [],
            'drafts' => $user['role'] === 'owner' ? Page::needingReview() : [],
        ]);
    }
}

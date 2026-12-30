<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Event;
use App\Models\Media;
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
        $isOwner = $user['role'] === 'owner';

        return $this->view('admin/dashboard', [
            'title' => 'Dashboard',
            'user' => $user,
            'stats' => [
                ['New messages', Submission::countNew('contact'), 'inbox', 'From the contact form'],
                ['Offers to help', Submission::countNew('volunteer') + Submission::countNew('partner') + Submission::countNew('give'), 'heart', 'Volunteers, partners and gifts'],
                ['Subscribers', Subscriber::countConfirmed(), 'mail-open', 'Confirmed by email'],
                ['Photos', Media::count(), 'images', 'In the media library'],
            ],
            'recent' => in_array($user['role'], ['owner', 'support'], true) ? Submission::latest(6) : [],
            'nextEvent' => Event::next(),
            'latestEvent' => Event::latestPast(),
            'placeholders' => $isOwner ? Setting::placeholders() : [],
            'drafts' => $isOwner ? Page::needingReview() : [],
            'launchTotal' => $isOwner ? Setting::countLaunchItems() + 3 : 0,
        ]);
    }
}

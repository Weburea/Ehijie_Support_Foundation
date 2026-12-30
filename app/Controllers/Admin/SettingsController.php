<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Setting;
use App\Services\Settings;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Validator;

/**
 * Contact details, social links and other site-wide details. Owners only.
 */
final class SettingsController extends AdminController
{
    private const GROUPS = [
        'general' => ['General', 'The foundation’s name, slogan and website address.'],
        'contact' => ['Contact', 'Shown in the footer and on the Contact page. Form messages go to the team email.'],
        'social' => ['Social media', 'Full links to the foundation’s pages. Leave empty to hide an icon.'],
        'legal' => ['Registration', 'Leave empty until registration is confirmed in writing.'],
    ];

    private const RULES = [
        'site_name' => 'required|string|max:190',
        'slogan' => 'nullable|string|max:190',
        'site_url' => 'required|url|max:190',
        'contact_email' => 'required|email|max:190',
        'notification_email' => 'required|email|max:190',
        'phone' => 'nullable|string|max:40',
        'whatsapp' => 'nullable|string|max:40',
        'address' => 'nullable|string|max:300',
        'youtube' => 'nullable|url|max:300',
        'facebook' => 'nullable|url|max:300',
        'instagram' => 'nullable|url|max:300',
        'linkedin' => 'nullable|url|max:300',
        'tiktok' => 'nullable|url|max:300',
        'x' => 'nullable|url|max:300',
        'registration_number' => 'nullable|string|max:60',
    ];

    private const TYPES = [
        'site_url' => 'url',
        'contact_email' => 'email',
        'notification_email' => 'email',
        'address' => 'textarea',
    ];

    public function show(Request $request): Response
    {
        $settings = Setting::adminAll();

        $sections = [];
        foreach (self::GROUPS as $group => [$title, $description]) {
            $fields = [];
            foreach ($settings as $key => $row) {
                if ($row['group_name'] !== $group || ! isset(self::RULES[$key])) {
                    continue;
                }
                $fields[] = [
                    'name' => $key,
                    'label' => $row['label'],
                    'type' => self::TYPES[$key] ?? (str_contains(self::RULES[$key], 'url') ? 'url' : 'text'),
                    'rows' => 2,
                    'required' => str_starts_with(self::RULES[$key], 'required'),
                    'value' => (string) $row['value'],
                    'hint' => $row['is_placeholder'] ? ((string) $row['value'] === '' ? 'Not set yet.' : 'Still a dummy value. Replace it before the website launches.') : null,
                ];
            }
            if ($fields !== []) {
                $sections[] = ['title' => $title, 'description' => $description, 'fields' => $fields];
            }
        }

        return $this->view('admin/form', [
            'title' => 'Settings',
            'intro' => 'Details used across the whole website.',
            'action' => self::adminUrl('settings'),
            'submit' => 'Save settings',
            'sections' => $sections,
        ]);
    }

    public function update(Request $request): Response
    {
        $validator = new Validator($request->all(), self::RULES);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all());
        }

        // Only changed values are saved, so a dummy stays marked as one until it is replaced.
        $settings = Setting::adminAll();
        $changed = 0;
        foreach ($validator->validated() as $key => $value) {
            $value = (string) ($value ?? '');
            if (isset($settings[$key]) && $value !== (string) $settings[$key]['value']) {
                Setting::put($key, $value);
                $changed++;
            }
        }
        Settings::flush();

        return $this->toAdmin('settings', $changed === 0 ? 'Nothing changed.' : 'Settings saved.');
    }
}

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
        'tracking' => ['Visitor statistics', 'Google Analytics and the Meta Pixel load only for visitors who accept those cookies in the cookie banner. Leave empty to switch them off.'],
        'api' => ['Website API', 'Other websites whose pages may read the API from a visitor’s browser. Apps and servers do not need to be listed.'],
    ];

    /** @var array<string, string|list<string>> */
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
        'api_allowed_origins' => 'nullable|string|max:2000',
        'google_analytics_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,20}$/'],
        'meta_pixel_id' => ['nullable', 'regex:/^\d{5,20}$/'],
    ];

    private const TYPES = [
        'site_url' => 'url',
        'contact_email' => 'email',
        'notification_email' => 'email',
        'address' => 'textarea',
        'api_allowed_origins' => 'textarea',
    ];

    private const HINTS = [
        'api_allowed_origins' => 'One website address per line, such as https://partner.org. Leave empty to allow none.',
        'google_analytics_id' => 'Starts with G-, such as G-AB12CD34EF. Found in Google Analytics under Admin, Data streams.',
        'meta_pixel_id' => 'The number from Meta Events Manager, such as 123456789012345.',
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
                $rules = (array) self::RULES[$key];
                $fields[] = [
                    'name' => $key,
                    'label' => $row['label'],
                    'type' => self::TYPES[$key] ?? (in_array('url', explode('|', implode('|', $rules)), true) ? 'url' : 'text'),
                    'rows' => 2,
                    'required' => in_array('required', explode('|', implode('|', $rules)), true),
                    'value' => (string) $row['value'],
                    'hint' => $row['is_placeholder'] ? ((string) $row['value'] === '' ? 'Not set yet.' : 'Still a dummy value. Replace it before the website launches.') : (self::HINTS[$key] ?? null),
                ];
                // An optional detail the foundation does not have (a social page it does
                // not use, a registration number not yet confirmed) can be left empty on
                // purpose, so it stops counting as a dummy before launch.
                if ($row['is_placeholder'] && (string) $row['value'] === '' && ! in_array('required', explode('|', implode('|', $rules)), true)) {
                    $fields[] = [
                        'name' => 'keep_empty_' . $key,
                        'label' => $key === 'registration_number' ? 'Not confirmed yet: leave it empty for now' : 'The foundation does not use this: leave it empty',
                        'type' => 'checkbox',
                        'value' => '0',
                    ];
                }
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

        $values = $validator->validated();
        if (array_key_exists('api_allowed_origins', $values)) {
            $values['api_allowed_origins'] = self::origins((string) ($values['api_allowed_origins'] ?? ''), $request);
        }

        // Only changed values are saved, so a dummy stays marked as one until it is replaced.
        $settings = Setting::adminAll();
        $changed = 0;
        foreach ($values as $key => $value) {
            $value = (string) ($value ?? '');
            if (isset($settings[$key]) && $value !== (string) $settings[$key]['value']) {
                Setting::put($key, $value);
                $changed++;
            } elseif (isset($settings[$key]) && $value === '' && $settings[$key]['is_placeholder'] && $request->input('keep_empty_' . $key) === '1') {
                // Left empty on purpose: no longer a dummy.
                Setting::put($key, '');
                $changed++;
            }
        }
        Settings::flush();

        return $this->toAdmin('settings', $changed === 0 ? 'Nothing changed.' : 'Settings saved.');
    }

    /**
     * Website addresses, one per line, each reduced to "https://host" (with a port if given).
     */
    private static function origins(string $text, Request $request): string
    {
        $list = [];
        foreach (preg_split('/[\s,]+/', trim($text)) ?: [] as $entry) {
            if ($entry === '') {
                continue;
            }
            $parts = parse_url($entry);
            if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
                throw new ValidationException(['api_allowed_origins' => '“' . mb_strimwidth($entry, 0, 60, '…') . '” is not a website address. Use the form https://partner.org.'], $request->all());
            }
            $list[] = strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
        }

        return implode("\n", array_values(array_unique($list)));
    }
}

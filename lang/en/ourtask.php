<?php

declare(strict_types=1);

return [
    'app_name' => 'OurTask',
    'tagline' => 'Plan Better. Work Smarter. Get Things Done.',

    'auth' => [
        'continue_with_google' => 'Continue with Google',
        'google_failed' => 'Google authentication failed. Please try again.',
        'google_email_missing' => 'Your Google account did not provide a valid email address.',
    ],

    'nav' => [
        'dashboard' => 'Dashboard',
        'inbox' => 'Inbox',
        'today' => 'Today',
        'upcoming' => 'Upcoming',
        'all_tasks' => 'All Tasks',
        'projects' => 'Projects',
        'habits' => 'Habits',
        'ai_assistant' => 'AI Assistant',
        'profile' => 'Profile',
        'logout' => 'Log Out',
    ],

    'preferences' => [
        'title' => 'Preferences',
        'description' => 'Configure your account language, appearance theme, and timezone.',
        'locale' => 'Language',
        'theme' => 'Theme',
        'timezone' => 'Timezone',
        'save' => 'Save Preferences',
        'saved' => 'Preferences saved.',
    ],

    'validation' => [
        'locale_required' => 'The language field is required.',
        'locale_invalid' => 'The selected language is invalid.',
        'theme_required' => 'The theme field is required.',
        'theme_invalid' => 'The selected theme is invalid.',
        'timezone_required' => 'The timezone field is required.',
        'timezone_invalid' => 'The selected timezone is invalid.',
    ],
];

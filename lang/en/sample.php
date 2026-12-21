<?php

return [

    'project' => [
        'name' => 'Website redesign',
        'description' => 'Sample project to look around: drag the cards between columns, open a task to see its details or filter the board by person, priority or label.',
    ],

    'labels' => [
        'design' => 'Design',
        'docs' => 'Docs',
    ],

    'roles' => [
        'frontend' => 'Frontend developer',
        'designer' => 'Product designer',
        'backend' => 'Backend developer',
    ],

    'tasks' => [
        'research' => [
            'title' => 'Interview five customers about the current site',
            'description' => "Find out what people look for first and where they get lost.\n\n- Prepare a short script\n- Record the sessions (with permission)\n- Summarize the findings in one page",
            'subtasks' => ['a' => 'Write the interview script', 'b' => 'Book the five sessions'],
            'comment' => 'Done. The main finding: nobody finds the pricing page from the home page.',
        ],
        'wireframes' => [
            'title' => 'Wireframes for home, pricing and contact',
            'description' => 'Low fidelity, gray boxes only. We validate the structure before any color.',
            'subtasks' => ['a' => 'Home', 'b' => 'Pricing', 'c' => 'Contact'],
        ],
        'design_system' => [
            'title' => 'Basic design system: colors, type and buttons',
            'description' => "Keep it small:\n\n1. Color palette with light and dark variants\n2. Type scale\n3. Buttons and form fields",
            'subtasks' => ['a' => 'Color palette', 'b' => 'Type scale', 'c' => 'Buttons and inputs'],
            'comment' => 'Shared the first version in the design file. Feedback welcome before Friday.',
        ],
        'auth' => [
            'title' => 'Log in and password reset for customers',
            'description' => 'Email and password. Rate limit the login form and send the reset link without telling whether the email exists.',
            'subtasks' => ['a' => 'Login form', 'b' => 'Password reset email'],
            'comment' => 'The reset email template is ready, waiting for the final copy.',
        ],
        'homepage' => [
            'title' => 'Build the new home page',
            'description' => 'Follow the approved wireframe. Mobile first.',
        ],
        'contact_form_bug' => [
            'title' => 'Contact form sends the message twice',
            'description' => "**Steps to reproduce**\n\n1. Fill in the form\n2. Double click on Send\n\n**Expected:** one message. **Actual:** two.",
            'comment' => 'Disabling the button after the first click should be enough.',
        ],
        'seo' => [
            'title' => 'Titles and descriptions for every page',
            'description' => 'One unique title and description per page, under 60 and 155 characters.',
            'subtasks' => ['a' => 'List all pages', 'b' => 'Write the texts'],
        ],
        'api_docs' => [
            'title' => 'Document the public API',
            'description' => 'Endpoints, parameters and one example per call.',
        ],
        'analytics' => [
            'title' => 'Privacy friendly analytics',
            'description' => 'No cookies, no personal data. Count visits and the most visited pages.',
        ],
        'dark_mode' => [
            'title' => 'Dark mode',
            'description' => 'Follow the system preference and let people switch it by hand.',
        ],
        'performance' => [
            'title' => 'Images in modern formats and lazy loaded',
            'description' => 'Serve WebP or AVIF with a fallback and load images below the fold only when needed.',
        ],
        'i18n' => [
            'title' => 'Translate the site into Spanish',
            'description' => 'Extract every text to translation files first.',
        ],
    ],

    'extra' => [
        'roles' => [
            'qa' => 'Quality assurance',
            'marketing' => 'Marketing',
        ],
        'mobile' => [
            'name' => 'Mobile app',
            'description' => 'First version of the iOS and Android app with the core features of the website.',
            'tasks' => [
                'onboarding' => 'Welcome and permission screens',
                'push' => 'Push notifications for orders',
                'offline' => 'Catalog available offline',
                'crash' => 'The app closes when rotating the screen in the cart',
                'store' => 'App Store and Google Play listings',
                'beta' => 'Closed beta with twenty users',
                'icon' => 'App icon and splash screen',
            ],
        ],
        'launch' => [
            'name' => 'Launch campaign',
            'description' => 'Everything needed to announce the new website: email, social media and press.',
            'labels' => ['social' => 'Social', 'email' => 'Email', 'press' => 'Press'],
            'tasks' => [
                'newsletter' => 'Announcement email to the customer list',
                'social' => 'Social media posting calendar',
                'press' => 'Press release and media list',
                'video' => 'Short video with what is new',
                'landing' => 'Campaign page',
                'ads' => 'Ad budget and audience',
            ],
        ],
    ],

];

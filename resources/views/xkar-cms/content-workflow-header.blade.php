<h1>{{ \App\Support\XkarAccess::SECTIONS[$section] ?? 'Content' }}</h1>
@include('xkar-cms.page-description', ['description' => match ($section) {
    'pages' => 'Manage website pages, arrange their hierarchy, and publish updates.',
    'stories' => 'Write and publish stories, news, and announcements.',
    'portfolio' => 'Manage the projects showcased in your portfolio.',
    default => 'Find and manage pages, stories, and portfolio projects.',
}])
@include('xkar-cms.content-tabs', ['contentSection' => $section])
<h2>{{ $workflowTitle }}</h2>

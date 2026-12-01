<?php

/*
 * What the command palette offers, by route name: adding a page or an action
 * is a line here, not a change to the view. `keywords` are more words each is
 * found by; `shortcut` is drawn beside it, and bound by you if at all; an
 * entry with `event` instead of `route` dispatches that browser event.
 */
return [
    'pages' => [
        ['label' => 'Home', 'route' => 'home', 'icon' => 'home', 'shortcut' => 'G+H'],
        ['label' => 'Inbox', 'route' => 'inbox', 'icon' => 'inbox', 'shortcut' => 'G+I', 'keywords' => 'messages mentions'],
        ['label' => 'My issues', 'route' => 'issues.mine', 'icon' => 'check-circle', 'shortcut' => 'G+M', 'keywords' => 'assigned tasks'],
        ['label' => 'Projects', 'route' => 'projects.index', 'icon' => 'folder', 'keywords' => 'boards'],
        ['label' => 'Cycles', 'route' => 'cycles.index', 'icon' => 'arrow-path', 'keywords' => 'sprints iterations'],
        ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'chart-bar', 'keywords' => 'charts velocity'],
        ['label' => 'Workspace settings', 'route' => 'settings.workspace', 'icon' => 'cog-6-tooth', 'keywords' => 'members billing'],
        ['label' => 'Notification settings', 'route' => 'settings.notifications', 'icon' => 'bell', 'keywords' => 'email alerts'],
    ],
    'actions' => [
        ['label' => 'New issue', 'route' => 'issues.create', 'icon' => 'plus', 'shortcut' => 'C', 'keywords' => 'create bug task'],
        ['label' => 'Invite people', 'route' => 'settings.members', 'icon' => 'user-plus', 'keywords' => 'team members'],
        ['label' => 'Copy link to this page', 'event' => 'copy-page-link', 'icon' => 'link', 'keywords' => 'share url'],
    ],
];

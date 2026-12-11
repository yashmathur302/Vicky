<?php

namespace App\View\Composers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NavbarComposer
{
    
public function compose(View $view): void
{
        $user = Auth::user();
        
        $defaultAvatar = asset('frontend/images/default-avatar.svg');

        $notifications = $this->sampleNotifications();
         $messages = $this->sampleMessages();

        $unreadNotifications = count(array_filter(
              $notifications,
            static fn (array $item): bool => ! empty($item['unread'])
        ));

        $view->with([
            'navUser' => [
                'name'  => $user?->name ?? 'User',
                'handle' => '@' . ($user?->username ?? 'username'),
                'avatar'   => $user?->avatar_url ?: $defaultAvatar,
            ],
            
            'defaultAvatar' => $defaultAvatar,
            'navNotifications' => $notifications,
            'navMessages' => $messages,
            'unreadNotifications' => $unreadNotifications,    
        ]);
}

    /* temporary placeholderss*/
    private function sampleNotifications(): array
    {
        return [
            ['name'  => 'Chris',  'text' =>  'shared your post in a group.',              'time'  => '2 hours ago', 'unread' => true],
           ['name'  => 'Robert', 'text' => 'replied to your comment.',                  'time' => '5 hours ago', 'unread' => true],
           ['name' => 'Kat',    'text' => 'invited you to the Chemistry Study Group.', 'time' => 'Yesterday',   'unread' => false],
            ['name' => 'Tom',    'text' => 'is hosting a webinar tomorrow.',            'time'  => '2 days ago',  'unread'  => false],
        ];
    }

    /* temporary placeholder messagess*/
private function sampleMessages(): array
{
    return [
        ['name'  => 'Bruce', 'text'  => 'Did you finish the assignment?',  'time' => '10:15 AM', 'unread' => true],
        ['name' => 'Ryan',  'text' => 'Sharing the lecture notes now.',  'time'  => '08:30 AM', 'unread' => false],
         ['name' => 'Alen',  'text' => "Let's revise together tonight.",  'time' => 'Mon',      'unread'  => true],
    ];
}
}
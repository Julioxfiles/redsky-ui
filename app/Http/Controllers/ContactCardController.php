<?php
declare(strict_types=1);

namespace App\Http\Controllers;

/**
 * Handles the contact card demonstration.
 *
 * @package App\Http\Controllers
 */
class ContactCardController
{
    /**
     * Displays the contact card examples.
     */
    public function index()
    {
        $contacts = [
            [
                'name' => 'John Smith',
                'avatar' => 'https://i.pravatar.cc/120?img=12',
                'message' => 'Hello! How are you doing?',
                'time' => '10:45 AM',
                'unread' => 3,
                'online' => true,
            ],
            [
                'name' => 'Sarah Johnson',
                'avatar' => 'https://i.pravatar.cc/120?img=47',
                'message' => 'See you tomorrow!',
                'time' => '9:30 AM',
                'unread' => 0,
                'online' => true,
            ],
            [
                'name' => 'Michael Brown',
                'avatar' => 'https://i.pravatar.cc/120?img=13',
                'message' => 'Thank you very much.',
                'time' => 'Yesterday',
                'unread' => 1,
                'online' => false,
            ],
            [
                'name' => 'Emily Davis',
                'avatar' => null,
                'message' => 'Can you send me the documents?',
                'time' => 'Yesterday',
                'unread' => 5,
                'online' => false,
            ],
            [
                'name' => 'Robert Wilson',
                'avatar' => 'https://i.pravatar.cc/120?img=60',
                'message' => 'Perfect! Talk to you later.',
                'time' => 'Monday',
                'unread' => 0,
                'online' => false,
            ],
        ];

        return view('contacts.index')
            ->withData([
                'contacts' => $contacts,
            ])
            ->layout('layouts.app')
            ->title('Contact List');
    }
}

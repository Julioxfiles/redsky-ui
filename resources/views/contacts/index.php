<?php
declare(strict_types=1);

use RedSky\Html\Components\Communication\ContactCard\ContactCard;

$contacts = $contacts ?? []; 
?>

<div class="contacts-page">

    <div class="contacts-header">
        <h2>My Contacts</h2>
        <p>Recent conversations and messages</p>
    </div>

    <div class="contacts-list">

        <?php foreach ($contacts as $contact): ?>

            <?php

            $card = (new ContactCard())
                ->name($contact['name'])
                ->message($contact['message'])
                ->time($contact['time'])
                ->unread($contact['unread'])
                ->online($contact['online']);

            if ($contact['avatar'] !== null) {
                $card->avatar($contact['avatar']);
            }

            ?>

            <?= $card->render() ?>

        <?php endforeach; ?>

    </div>

</div>

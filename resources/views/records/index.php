<?php
declare(strict_types=1);

use RedSky\Html\Components\Data\RecordCard\RecordCard;

$records = $records ?? [];

?>

<div class="records-page">

    <div class="records-header">
        <h2>System Records</h2>
        <p>Manage your products, users, services and other resources.</p>
    </div>

    <div class="records-list" style="width: 100%; max-width: 400px;">

        <?php foreach ($records as $record): ?>

            <?php

            $card = (new RecordCard())
                ->name($record['name'])
                ->description($record['description'])
                ->createdAt($record['created_at'])
                ->status($record['status']);

            if (($record['image'] ?? null) !== null) {
                $card
                    ->image($record['image'])
                    ->imageAlt($record['image_alt'] ?? '');
            }

            foreach (($record['details'] ?? []) as $label => $value) {
                $card->addDetail($label, $value);
            }

            foreach (($record['links'] ?? []) as $link) {
                $card->addLink(
                    $link['label'],
                    $link['url'],
                    $link['class'] ?? ''
                );
            }

            ?>

            <?= $card->render() ?>

        <?php endforeach; ?>

    </div>

</div>
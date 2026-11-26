<?php
declare(strict_types=1);

use RedSky\Html\Components\Layout\Card\BootstrapCard;
use RedSky\Html\Components\Media\Image\Image;
use RedSky\Html\Components\Navigation\Link\Link;

/*
|--------------------------------------------------------------------------
| Datos de prueba
|--------------------------------------------------------------------------
|
| Si el controlador proporciona $cards, utilizaremos esos datos.
| De lo contrario, mostraremos los siguientes registros.
|
*/

$cards = $cards ?? []; 

/*
|--------------------------------------------------------------------------
| Vista
|--------------------------------------------------------------------------
*/

?>

<h1>Tarjetas</h1>

<p>Ejemplo de tarjetas utilizando el componente Card de RedSky HTML.</p>

<div class="cards-container">

    <div class="card-grid">

        <?php foreach ($cards as $item): ?>

            <?php

            $card = new BootstrapCard();

            $card
                ->class('bootstrap-card')
                ->image(
                    (new Image(
                        $item['image'],
                        $item['image_alt'] ?? ''
                    ))
                    ->lazy()
                )
                ->title(
                    htmlspecialchars(
                        $item['title'],
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    )
                )
                ->bodyContent(
                    htmlspecialchars(
                        $item['content'],
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    )
                );

            foreach ($item['links'] ?? [] as $linkData) {

                $link = new Link(
                    $linkData['url'],
                    htmlspecialchars(
                        $linkData['label'],
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    )
                );

                $link->class(
                    $linkData['class'] ?? 'btn btn-primary'
                );

                $card->action($link);
            }

            ?>

            <?= $card->render() ?>

        <?php endforeach; ?>

    </div>

</div>

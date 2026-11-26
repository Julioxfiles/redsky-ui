<?php

namespace App\Http\Controllers;

class BootstrapCardController
{
    public function index()
    {
        $cards = $cards ?? [
            [
                'image' => 'https://picsum.photos/seed/product-one/400/180',
                'image_alt' => 'Producto uno',
                'title' => 'Producto uno',
                'content' => 'Este es el primer producto. Una descripción para comprobar cómo se distribuye el contenido dentro de la tarjeta.',
                'links' => [
                    [
                        'label' => 'Ver detalles',
                        'url' => '/products/1',
                        'class' => 'btn btn-primary',
                    ],
                    [
                        'label' => 'Editar',
                        'url' => '/products/1/edit',
                        'class' => 'btn btn-secondary',
                    ],
                    [
                        'label' => 'Eliminar',
                        'url' => '/products/1/delete',
                        'class' => 'btn btn-danger',
                    ],
                ],
            ],
            [
                'image' => 'https://picsum.photos/seed/product-two/400/180',
                'image_alt' => 'Producto dos',
                'title' => 'Producto dos',
                'content' => 'Segundo producto de prueba. Esta descripción tiene una longitud diferente para comprobar el comportamiento de las tarjetas.',
                'links' => [
                    [
                        'label' => 'Ver detalles',
                        'url' => '/products/2',
                        'class' => 'btn btn-primary',
                    ],
                    [
                        'label' => 'Editar',
                        'url' => '/products/2/edit',
                        'class' => 'btn btn-secondary',
                    ],
                ],
            ],
            [
                'image' => 'https://picsum.photos/seed/product-three/400/180',
                'image_alt' => 'Producto tres',
                'title' => 'Producto tres',
                'content' => 'Descripción breve del tercer producto.',
                'links' => [
                    [
                        'label' => 'Ver detalles',
                        'url' => '/products/3',
                        'class' => 'btn btn-primary',
                    ],
                ],
            ],
        ];


        return view('cards.index')
            ->withData([
                'cards' => $cards
            ])
            ->layout('layouts.app')
            ->title('Listado de tarjetas');
    }
}
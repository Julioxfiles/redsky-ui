<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use RedSky\Framework\Http\Request;
use RedSky\Framework\Http\Response;

class HomeController
{
    /**
     * Display the application home page.
     */
    public function index(Request $request)
    {
        return view('home.index')
            ->withData([
                'title' => 'Dashboard',
                'applicationName' => 'RedSky UI',
            ])
            ->layout('layouts.app-layout');
    }

}

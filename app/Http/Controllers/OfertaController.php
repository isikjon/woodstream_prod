<?php

namespace App\Http\Controllers;

class OfertaController extends Controller
{
    public function prodazha()
    {
        return view('oferta.prodazha');
    }

    public function remont()
    {
        return view('oferta.remont');
    }
}

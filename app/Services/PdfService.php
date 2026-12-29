<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;

class PdfService
{
    /**
     * Build a DomPDF instance for a Blade view.
     */
    public function load(string $view, array $data = [], string $paper = 'a4', string $orientation = 'portrait')
    {
        return Pdf::loadView($view, $data)->setPaper($paper, $orientation);
    }

    /**
     * Render a view and return a download response.
     */
    public function download(string $view, array $data = [], string $filename = 'document.pdf', string $paper = 'a4', string $orientation = 'portrait')
    {
        return $this->load($view, $data, $paper, $orientation)->download($filename);
    }

    /**
     * Render a view and stream it inline.
     */
    public function stream(string $view, array $data = [], string $filename = 'document.pdf', string $paper = 'a4', string $orientation = 'portrait')
    {
        return $this->load($view, $data, $paper, $orientation)->stream($filename);
    }
}
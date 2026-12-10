<?php

namespace App\Providers;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // sisipkan pop-up ke semua halaman HTML
        Event::listen(RequestHandled::class, function (RequestHandled $event) {
            $response = $event->response;

            if (!$response instanceof \Illuminate\Http\Response) {
                return;
            }

            $html = (string) $response->getContent();

            if (!str_contains($html, '</body>') || str_contains($html, 'id="syPopup"')) {
                return;
            }

            $asli = $response->original;
            $response->setContent(str_replace('</body>', view('popup')->render() . '</body>', $html));
            $response->original = $asli;
        });
    }
}

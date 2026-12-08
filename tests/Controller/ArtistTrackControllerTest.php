<?php

namespace App\Tests\Controller;

use App\Controller\ArtistTrackController;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class ArtistTrackControllerTest extends TestCase
{
    public function testDetectRejectedUploadExplainsOversizedMultipartRequest(): void
    {
        $request = Request::create('/artist/tracks/new', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'multipart/form-data; boundary=unit-test',
        ]);
        $request->headers->set('Content-Length', (string) (81 * 1024 * 1024));

        $controller = new ArtistTrackController();
        $bound = \Closure::bind(
            fn (Request $request) => $this->detectRejectedUpload($request),
            $controller,
            $controller
        );

        $message = $bound($request);

        $this->assertNotNull($message);
        $this->assertStringContainsString('trop volumineux', $message);
        $this->assertStringContainsString('80 Mo', $message);
    }
}

<?php

namespace Webkul\Installer\Http\Controllers;

use Illuminate\Http\Response as IlluminateResponse;

class ImageCacheController
{
    /**
     * Local brand image served under the legacy `/cache/{filename}` route.
     * Kept so cached references to the route still resolve; the response is
     * always served from this file and is never fetched from an upstream
     * server.
     */
    protected string $assetPath = __DIR__.'/../../Resources/assets/images/favicon.ico';

    /**
     * Get HTTP response of template applied image file
     *
     * @param  string  $filename
     * @return Illuminate\Http\Response
     */
    public function getImage($filename)
    {
        $content = (string) @file_get_contents($this->assetPath);

        if ($content === '') {
            return new IlluminateResponse('', 404, []);
        }

        return $this->buildResponse($content);
    }

    /**
     * Builds HTTP response from given image data
     *
     * @param  string  $content
     * @return Illuminate\Http\Response
     */
    protected function buildResponse($content)
    {
        /**
         * Define mime type
         */
        $mime = finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $content);

        /**
         * Respond with 304 not modified if browser has the image cached
         */
        $eTag = md5($content);

        $notModified = isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] == $eTag;

        $content = $notModified ? null : $content;

        $statusCode = $notModified ? 304 : 200;

        /**
         * Return http response
         */
        return new IlluminateResponse($content, $statusCode, [
            'Content-Type' => $mime,
            'Cache-Control' => 'max-age=10080, public',
            'Content-Length' => strlen($content),
            'Etag' => $eTag,
        ]);
    }
}

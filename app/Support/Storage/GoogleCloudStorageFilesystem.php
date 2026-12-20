<?php

namespace App\Support\Storage;

use Illuminate\Filesystem\FilesystemAdapter;
use League\Flysystem\Config;
use League\Flysystem\GoogleCloudStorage\GoogleCloudStorageAdapter;

/**
 * Laravel disk for Google Cloud Storage with public and signed (temporary) URL support.
 */
class GoogleCloudStorageFilesystem extends FilesystemAdapter
{
    public function url($path)
    {
        if (! empty($this->config['url'])) {
            return $this->concatPathToUrl($this->config['url'], ltrim(($this->config['path_prefix'] ?? '') . '/' . $path, '/'));
        }

        /** @var GoogleCloudStorageAdapter $adapter */
        $adapter = $this->adapter;

        return $adapter->publicUrl($path, new Config);
    }

    public function providesTemporaryUrls()
    {
        return true;
    }

    public function temporaryUrl($path, $expiration, array $options = [])
    {
        /** @var GoogleCloudStorageAdapter $adapter */
        $adapter = $this->adapter;

        return $adapter->temporaryUrl($path, $expiration, new Config($options));
    }
}

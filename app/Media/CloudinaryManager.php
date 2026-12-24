<?php

declare(strict_types=1);

namespace App\Media;

use App\Core\Application;
use App\Core\LogManager;
use Cloudinary\Cloudinary;

class CloudinaryManager
{
    protected Cloudinary $cloudinary;
    protected bool $isLocal;
    protected array $config = [];
    protected string $pemFile;

    public function __construct(
        protected Application $app,
        protected LogManager $logger,
    ) {
        $this->config = $this->app
            ->config()
            ->get('cloudinary');

        $this->cloudinary = new Cloudinary($this->config);

        $this->initialize();
    }

    // =========================================
    // INITIALIZE CLOUDINARY SETUP
    // =========================================
    public function initialize(): void
    {
        $this->isLocal =
            in_array(
                $_SERVER['SERVER_NAME'] ?? 'localhost',
                ['localhost', '127.0.0.1'],
                true
            )
            || PHP_SAPI === 'cli';

        $this->pemFile = $this->config['pem_file'];

        $this->logger
            ->channel('media')
            ->info('CloudinaryManager initialized');

        if (!file_exists($this->pemFile)) {

            $this->logger
                ->channel('media')
                ->warning("PEM file not found at {$this->pemFile}");
        }
    }

    // =========================================
    // DETECT FILE TYPE
    // =========================================
    public function detect(
        string $url
    ): string {

        $path = parse_url($url, PHP_URL_PATH);

        $ext = strtolower(
            pathinfo($path, PATHINFO_EXTENSION)
        );

        if (in_array($ext, [
            'jpg',
            'jpeg',
            'png',
            'gif',
            'webp'
        ], true)) {
            return 'image';
        }

        if (in_array($ext, [
            'mp4',
            'webm',
            'avi',
            'mov',
            'mkv'
        ], true)) {
            return 'video';
        }

        return 'raw';
    }

    // =========================================
    // EXTRACT PUBLIC ID
    // =========================================
    private function extract(
        string $url
    ): string {

        $path = parse_url($url, PHP_URL_PATH);

        if (!$path) {
            return '';
        }

        $parts = explode(
            '/',
            trim($path, '/')
        );

        $uploadIndex = array_search(
            'upload',
            $parts,
            true
        );

        if ($uploadIndex === false) {
            return '';
        }

        $publicIdParts = array_slice(
            $parts,
            $uploadIndex + 1
        );

        // Remove Cloudinary version
        if (
            isset($publicIdParts[0]) &&
            preg_match(
                '/^v\d+$/',
                $publicIdParts[0]
            )
        ) {
            array_shift($publicIdParts);
        }

        if (empty($publicIdParts)) {
            return '';
        }

        $lastPart = array_pop($publicIdParts);

        $filename = pathinfo(
            $lastPart,
            PATHINFO_FILENAME
        );

        if ($filename === '') {
            return '';
        }

        $publicIdParts[] = $filename;

        return implode(
            '/',
            $publicIdParts
        );
    }

    // =========================================
    // DELETE SINGLE FILE
    // =========================================
    public function delete(
        string $url
    ): void {

        $this->logger
            ->channel('media')
            ->info('Deleting file...', [
                'file' => $url
            ]);

        $resourceType = $this->detect($url);
        $publicId     = $this->extract($url);

        if ($publicId === '') {

            $this->logger
                ->channel('media')
                ->error('Invalid public_id from url', [
                    'file' => $url
                ]);

            throw new \RuntimeException(
                'Unable to extract Cloudinary public ID from URL.'
            );
        }

        $options = [
            'resource_type' => $resourceType
        ];

        // =========================================
        // SSL HANDLING
        // =========================================
        if ($this->isLocal) {
            $options['curl_options'] = [
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0
            ];
        } else {
            if (!file_exists($this->pemFile)) {

                $this->logger
                    ->channel('media')
                    ->error('SSL certificate missing', [
                        'file' => $this->pemFile
                    ]);

                throw new \RuntimeException(
                    'SSL certificate not found.'
                );
            }

            $options['curl_options'] = [
                CURLOPT_CAINFO => $this->pemFile,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2
            ];
        }

        try {
            $result = $this->cloudinary
                ->uploadApi()
                ->destroy($publicId, $options);

            $this->logger
                ->channel('media')
                ->info('Delete operation completed', [
                    'result' => $result
                ]);

            if (
                ($result['result'] ?? null) === 'ok'
            ) {

                $this->logger
                    ->channel('media')
                    ->info("File deleted successfully", [
                        'file' => $publicId
                    ]);

                return;
            }

            $this->logger
                ->channel('media')
                ->info('File deletion inconclusive', [
                    'result' => $result
                ]);

        } catch (\Throwable $e) {

            $this->logger
                ->channel('media')
                ->error("Error deleting media: {$publicId}", [
                    'details' => $e->getMessage()
                ]);

            throw $e;
        }
    }

    // =========================================
    // DELETE BULK FILES
    // =========================================
    public function deleteBulk(
        array $urls
    ): void {
        
        $grouped = [
            'image' => [],
            'video' => [],
            'raw'   => []
        ];

        foreach ($urls as $url) {
            $publicId = $this->extract($url);

            if ($publicId === '') {

                $this->logger
                    ->channel('media')
                    ->warning("Unable to extract public ID", [
                        'file' => $url
                    ]);

                continue;
            }

            $type = $this->detect($url);

            $grouped[$type][] = $publicId;
        }

        $this->deleteGrouped($grouped);
    }

    // =========================================
    // DELETE GROUPED FILES
    // =========================================
    private function deleteGrouped(
        array $grouped
    ): void {

        $results = [];

        foreach ($grouped as $type => $publicIds) {
            if (empty($publicIds)) {
                continue;
            }

            try {
                $result = $this->cloudinary
                    ->adminApi()
                    ->deleteAssets(
                        $publicIds,
                        [
                            'resource_type' => $type
                        ]
                    );

                $results[$type] = $result;

            } catch (\Throwable $e) {
                $results[$type] = [
                    'error' => $e->getMessage()
                ];
            }
        }

        $this->logger
            ->channel('media')
            ->warning("Cloudinary bulk delete operation completed", [
                'result' => $results
            ]);
    }
}
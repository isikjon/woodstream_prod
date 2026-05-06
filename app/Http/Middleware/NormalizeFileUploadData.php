<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeFileUploadData
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('livewire/update') && $request->isMethod('POST')) {
            $content = $request->getContent();

            if (!empty($content) && is_string($content)) {
                $data = json_decode($content, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                    $normalized = $this->normalizeAllFileFields($data);

                    if ($normalized) {
                        $request->initialize(
                            $request->query->all(),
                            $request->request->all(),
                            $request->attributes->all(),
                            $request->cookies->all(),
                            $request->files->all(),
                            $request->server->all(),
                            json_encode($data)
                        );
                    }
                }
            }
        }

        return $next($request);
    }

    protected function normalizeAllFileFields(array &$data): bool
    {
        $normalized = false;
        $fileFields = ['gallery_upload', 'avatar_upload', 'images', 'image', 'file', 'files', 'photo', 'photos'];

        $this->recursiveNormalize($data, $fileFields, $normalized);

        return $normalized;
    }

    protected function recursiveNormalize(&$data, array $fileFields, bool &$normalized): void
    {
        if (!is_array($data)) {
            return;
        }

        foreach ($data as $key => &$value) {
            if ($value === null) {
                continue;
            }

            $isFileField = false;
            if (is_string($key)) {
                $keyLower = strtolower($key);
                foreach ($fileFields as $field) {
                    if ($key === $field || str_contains($keyLower, $field)) {
                        $isFileField = true;
                        break;
                    }
                }
            }

            if ($isFileField && !is_array($value)) {
                if (is_string($value) && $value !== '') {
                    $value = [$value];
                } else {
                    $value = [];
                }
                $normalized = true;
            } elseif (is_array($value)) {
                $this->recursiveNormalize($value, $fileFields, $normalized);
            }
        }
    }
}

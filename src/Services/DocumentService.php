<?php

/**
 * Servicio responsable de gestionar las operaciones de documentos
 * mediante la API de FastAPI.
 *
 * La autenticación y renovación de tokens se delegan en AuthService.
 */

final class DocumentService
{
    /**
     * Extensiones de archivo permitidas por el backend.
     */
    private const ALLOWED_EXTENSIONS = [
        'txt',
        'md',
        'pdf',
        'docx',
    ];

    /**
     * Tamaño máximo permitido: 50 MB.
     */
    private const MAX_FILE_SIZE = 50 * 1024 * 1024;

    /**
     * Consulta el listado de documentos.
     *
     * Permite aplicar paginación y filtros.
     */
    public static function getDocuments(array $filters = []): array
    {
        $limit = $filters['limit'] ?? 20;
        $offset = $filters['offset'] ?? 0;

        if (
            filter_var($limit, FILTER_VALIDATE_INT) === false ||
            $limit < 1 ||
            $limit > 100
        ) {
            return self::errorResult(
                422,
                'El límite debe estar entre 1 y 100.'
            );
        }

        if (
            filter_var($offset, FILTER_VALIDATE_INT) === false ||
            $offset < 0
        ) {
            return self::errorResult(
                422,
                'El desplazamiento no puede ser negativo.'
            );
        }

        $query = [
            'limit' => $limit,
            'offset' => $offset,
        ];

        if (isset($filters['filename'])) {
            $filename = trim((string) $filters['filename']);

            if ($filename !== '') {
                $query['filename'] = $filename;
            }
        }

        if (isset($filters['format'])) {
            $format = strtolower(trim((string) $filters['format']));

            if (!in_array($format, self::ALLOWED_EXTENSIONS, true)) {
                return self::errorResult(
                    422,
                    'El formato de documento solicitado no es válido.'
                );
            }

            $query['format'] = $format;
        }

        $endpoint = '/documents?' . http_build_query($query);

        return AuthService::requestAuthenticated(
            'GET',
            $endpoint
        );
    }

    /**
     * Consulta los detalles de un documento específico.
     */
    public static function getDocument(int $documentId): array
    {
        if ($documentId <= 0) {
            return self::errorResult(
                422,
                'El identificador del documento no es válido.'
            );
        }

        return AuthService::requestAuthenticated(
            'GET',
            '/documents/' . $documentId
        );
    }

    /**
     * Sube un documento a FastAPI mediante multipart/form-data.
     *
     * El nombre identificador del documento es obligatorio.
     */
    public static function uploadDocument(
        string $temporaryPath,
        string $originalFilename,
        string $sourceLabel
    ): array {
        $sourceLabel = trim($sourceLabel);

        if ($sourceLabel === '') {
            return self::errorResult(
                422,
                'El nombre identificador del documento es obligatorio.'
            );
        }

        if (mb_strlen($sourceLabel, 'UTF-8') > 100) {
            return self::errorResult(
                422,
                'El nombre identificador no puede superar los 100 caracteres.'
            );
        }

        if (
            $temporaryPath === '' ||
            !is_file($temporaryPath) ||
            !is_readable($temporaryPath)
        ) {
            return self::errorResult(
                422,
                'No se encontró un archivo válido para subir.'
            );
        }

        $fileSize = filesize($temporaryPath);

        if ($fileSize === false || $fileSize <= 0) {
            return self::errorResult(
                422,
                'El archivo está vacío o no se pudo determinar su tamaño.'
            );
        }

        if ($fileSize > self::MAX_FILE_SIZE) {
            return self::errorResult(
                422,
                'El archivo supera el tamaño máximo permitido de 50 MB.'
            );
        }

        $originalFilename = basename(
            str_replace('\\', '/', $originalFilename)
        );

        if ($originalFilename === '') {
            return self::errorResult(
                422,
                'El nombre del archivo no es válido.'
            );
        }

        $extension = strtolower(
            pathinfo($originalFilename, PATHINFO_EXTENSION)
        );

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return self::errorResult(
                422,
                'El formato del archivo no está permitido.'
            );
        }

        if (!class_exists('CURLFile')) {
            return self::errorResult(
                500,
                'La extensión cURL de PHP no está disponible.'
            );
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);

        if ($mimeType === false) {
            return self::errorResult(
                422,
                'No fue posible identificar el tipo de archivo.'
            );
        }

        $multipartData = [
            'file' => new CURLFile(
                $temporaryPath,
                $mimeType,
                $originalFilename
            ),
            'source_label' => $sourceLabel,
        ];

        return AuthService::requestAuthenticated(
            'POST',
            '/documents/upload',
            $multipartData,
            true
        );
    }

    /**
     * Elimina un documento mediante su identificador.
     *
     * FastAPI restringe esta operación al rol administrador.
     */
    public static function deleteDocument(int $documentId): array
    {
        if ($documentId <= 0) {
            return self::errorResult(
                422,
                'El identificador del documento no es válido.'
            );
        }

        return AuthService::requestAuthenticated(
            'DELETE',
            '/documents/' . $documentId
        );
    }

    /**
     * Genera respuestas de error locales manteniendo
     * la estructura utilizada por ApiClient.
     */
    private static function errorResult(
        int $status,
        string $message
    ): array {
        return [
            'status' => $status,
            'success' => false,
            'data' => [
                'detail' => $message,
            ],
        ];
    }
}

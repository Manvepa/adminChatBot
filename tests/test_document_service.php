<?php

/**
 * Pruebas unitarias de DocumentService.
 *
 * Estas pruebas verifican las validaciones locales sin realizar
 * solicitudes HTTP ni modificar información en FastAPI.
 */

// Simula AuthService para detectar solicitudes inesperadas.
final class AuthService
{
    public static function requestAuthenticated(
        string $method,
        string $endpoint,
        ?array $data = null,
        bool $multipart = false
    ): array {
        throw new RuntimeException(
            "No debía realizarse una solicitud HTTP: {$method} {$endpoint}"
        );
    }
}

// Carga el servicio que vamos a probar.
require_once __DIR__ . '/../src/Services/DocumentService.php';

// Contadores de resultados.
$passed = 0;
$failed = 0;

/**
 * Ejecuta una prueba y muestra su resultado.
 */
function test(string $description, callable $callback): void
{
    global $passed, $failed;

    try {
        $callback();

        $passed++;

        echo "[PASS] {$description}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;

        echo "[FAIL] {$description}" . PHP_EOL;
        echo "       " . $exception->getMessage() . PHP_EOL;
    }
}

/**
 * Comprueba que el resultado tenga el estado y mensaje esperados.
 */
function assertError(array $result, int $expectedStatus): void
{
    if (($result['success'] ?? null) !== false) {
        throw new RuntimeException('Se esperaba una respuesta de error.');
    }

    if (($result['status'] ?? null) !== $expectedStatus) {
        throw new RuntimeException(
            "Se esperaba HTTP {$expectedStatus}, se obtuvo " .
            ($result['status'] ?? 'sin estado')
        );
    }
}

echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo " PRUEBAS DE DocumentService.php" . PHP_EOL;
echo "========================================" . PHP_EOL;

// Prueba 1: source_label vacío.
test('Rechaza un nombre identificador vacío', function (): void {
    $result = DocumentService::uploadDocument(
        '',
        'manual.pdf',
        ''
    );

    assertError($result, 422);
});

// Prueba 2: source_label con más de 100 caracteres.
test('Rechaza un nombre identificador superior a 100 caracteres', function (): void {
    $result = DocumentService::uploadDocument(
        '',
        'manual.pdf',
        str_repeat('A', 101)
    );

    assertError($result, 422);
});

// Prueba 3: archivo inexistente.
test('Rechaza un archivo inexistente', function (): void {
    $result = DocumentService::uploadDocument(
        __DIR__ . '/archivo_inexistente.pdf',
        'manual.pdf',
        'Manual de prueba'
    );

    assertError($result, 422);
});

// Prueba 4: identificador inválido al consultar.
test('Rechaza un identificador de documento igual a cero', function (): void {
    $result = DocumentService::getDocument(0);

    assertError($result, 422);
});

// Prueba 5: identificador negativo al eliminar.
test('Rechaza un identificador negativo al eliminar', function (): void {
    $result = DocumentService::deleteDocument(-1);

    assertError($result, 422);
});

// Prueba 6: límite superior al permitido.
test('Rechaza un límite de consulta superior a 100', function (): void {
    $result = DocumentService::getDocuments([
        'limit' => 101,
        'offset' => 0,
    ]);

    assertError($result, 422);
});

// Prueba 7: desplazamiento negativo.
test('Rechaza un desplazamiento negativo', function (): void {
    $result = DocumentService::getDocuments([
        'limit' => 20,
        'offset' => -1,
    ]);

    assertError($result, 422);
});

// Prueba 8: formato no permitido.
test('Rechaza un formato de documento no permitido', function (): void {
    $result = DocumentService::getDocuments([
        'limit' => 20,
        'offset' => 0,
        'format' => 'exe',
    ]);

    assertError($result, 422);
});

// Resumen de resultados.
echo PHP_EOL;
echo "========================================" . PHP_EOL;
echo " RESUMEN DE PRUEBAS" . PHP_EOL;
echo "========================================" . PHP_EOL;

echo "Pruebas exitosas: {$passed}" . PHP_EOL;
echo "Pruebas fallidas: {$failed}" . PHP_EOL;

echo PHP_EOL;

exit($failed > 0 ? 1 : 0);

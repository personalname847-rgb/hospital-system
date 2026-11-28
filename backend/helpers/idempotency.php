<?php

declare(strict_types=1);

function getApiIdempotencyKey(): ?string
{
    $key = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null;
    if ($key === null || $key === '') {
        return null;
    }
    if (!is_string($key)
        || !preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $key
        )) {
        jsonError('A valid idempotency key is required.', [], 400);
    }

    return strtolower($key);
}

function getApiIdempotencyHash(array $requestData): string
{
    $encoded = json_encode(
        $requestData,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if (!is_string($encoded)) {
        throw new RuntimeException('Unable to encode idempotency request data.');
    }

    return hash('sha256', $encoded);
}

function isDuplicateKeyException(PDOException $exception): bool
{
    $errorInfo = $exception->errorInfo;
    return is_array($errorInfo)
        && isset($errorInfo[1])
        && (int) $errorInfo[1] === 1062;
}

function findApiIdempotencyRequest(
    PDO $database,
    int $userId,
    string $endpoint,
    string $key,
    string $requestHash
): ?array {
    $statement = $database->prepare(
        'SELECT request_hash, response_status, resource_id
         FROM api_idempotency
         WHERE user_id = :user_id
           AND endpoint = :endpoint
           AND idempotency_key = :idempotency_key
         LIMIT 1'
    );
    $statement->execute([
        'user_id' => $userId,
        'endpoint' => $endpoint,
        'idempotency_key' => $key,
    ]);
    $record = $statement->fetch();
    if ($record === false) {
        return null;
    }
    if (!hash_equals((string) $record['request_hash'], $requestHash)) {
        jsonError(
            'This idempotency key was already used with different request data.',
            [],
            409
        );
    }
    if ((int) $record['response_status'] !== 201 || $record['resource_id'] === null) {
        jsonError('This request is still being processed. Retry it shortly.', [], 409);
    }

    return $record;
}

function claimApiIdempotencyRequest(
    PDO $database,
    int $userId,
    string $endpoint,
    string $key,
    string $requestHash
): bool {
    try {
        $statement = $database->prepare(
            'INSERT INTO api_idempotency
                (user_id, endpoint, idempotency_key, request_hash)
             VALUES
                (:user_id, :endpoint, :idempotency_key, :request_hash)'
        );
        $statement->execute([
            'user_id' => $userId,
            'endpoint' => $endpoint,
            'idempotency_key' => $key,
            'request_hash' => $requestHash,
        ]);
        return true;
    } catch (PDOException $exception) {
        if (isDuplicateKeyException($exception)) {
            return false;
        }
        throw $exception;
    }
}

function completeApiIdempotencyRequest(
    PDO $database,
    int $userId,
    string $endpoint,
    string $key,
    int $resourceId
): void {
    $statement = $database->prepare(
        'UPDATE api_idempotency
         SET response_status = 201, resource_id = :resource_id
         WHERE user_id = :user_id
           AND endpoint = :endpoint
           AND idempotency_key = :idempotency_key'
    );
    $statement->execute([
        'resource_id' => $resourceId,
        'user_id' => $userId,
        'endpoint' => $endpoint,
        'idempotency_key' => $key,
    ]);
    if ($statement->rowCount() !== 1) {
        throw new RuntimeException('Unable to complete the idempotency record.');
    }
}

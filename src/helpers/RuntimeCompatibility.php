<?php

namespace crocodicstudio\crudbooster\helpers;

/** Keep legacy runtime input handling explicit; no external calls or state. */
final class RuntimeCompatibility
{
    public static function bearerToken($header): ?string
    {
        // Preserve the token bytes, never trim characters from the token itself.
        if (!is_string($header) || !preg_match('#\ABearer +([A-Za-z0-9._~+/-]+=*)\z#iD', $header, $match)) {
            return null;
        }
        return $match[1];
    }

    public static function userAgentAllowed($allowed, $agent): bool
    {
        if ($allowed === null || $allowed === []) {
            return true;
        }
        if (!is_array($allowed) || !is_string($agent) || $agent === '') {
            return false;
        }
        foreach ($allowed as $needle) {
            if (!is_string($needle) || trim($needle) === '') {
                return false;
            }
        }
        foreach ($allowed as $needle) {
            if (stripos($agent, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    public static function attachmentPaths($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Email attachments must be an array of paths.');
        }
        foreach ($value as $path) {
            if (!is_string($path) || trim($path) === '') {
                throw new \InvalidArgumentException('Invalid email attachment path.');
            }
        }
        return $value;
    }

    public static function queuedAttachments($serialized): array
    {
        if ($serialized === null || $serialized === '') {
            return [];
        }
        if (!is_string($serialized) || strpos($serialized, 'a:') !== 0) {
            throw new \InvalidArgumentException('Invalid stored attachment list.');
        }
        $value = @unserialize($serialized, ['allowed_classes' => false, 'max_depth' => 16]);
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Invalid stored attachment list.');
        }
        return self::attachmentPaths($value);
    }
}

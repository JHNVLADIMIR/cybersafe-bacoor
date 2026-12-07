<?php
/**
 * Evidence type/signature checks shared by report uploads and tests.
 */
declare(strict_types=1);

/**
 * Returns the accepted MIME type for a supported file extension.
 */
function evidence_mime_for_extension(string $extension): ?string
{
    return [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
    ][strtolower($extension)] ?? null;
}

/**
 * Verifies the leading bytes match the claimed extension's known signature.
 */
function evidence_magic_matches(string $extension, string $header): bool
{
    return match (strtolower($extension)) {
        'jpg', 'jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
        'png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
        'pdf' => str_starts_with($header, '%PDF-'),
        default => false,
    };
}

/**
 * Enforces the per-file upload size limit before storage.
 */
function evidence_size_is_allowed(int $size): bool
{
    return $size > 0 && $size <= 5 * 1024 * 1024;
}

/**
 * Limits one report to five evidence attachments.
 */
function evidence_count_is_allowed(int $count): bool
{
    return $count >= 0 && $count <= 5;
}

/**
 * Allows download only for newly verified or successfully backfilled evidence.
 */
function evidence_provenance_is_downloadable(string $status): bool
{
    return in_array($status, ['verified', 'legacy_verified'], true);
}

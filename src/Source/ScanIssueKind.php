<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

enum ScanIssueKind: string
{
    case ExcludedHidden = 'EXCLUDED_HIDDEN';
    case ExcludedDirectory = 'EXCLUDED_DIRECTORY';
    case ExcludedSymlink = 'EXCLUDED_SYMLINK';
    case ExcludedSpecialFile = 'EXCLUDED_SPECIAL_FILE';
    case UnsupportedFile = 'UNSUPPORTED_FILE';
    case ReadError = 'READ_ERROR';
    case FileSizeLimit = 'FILE_SIZE_LIMIT';
    case TotalBytesLimit = 'TOTAL_BYTES_LIMIT';
    case IndexedFilesLimit = 'INDEXED_FILES_LIMIT';
    case VisitedEntriesLimit = 'VISITED_ENTRIES_LIMIT';
    case DirectoryDepthLimit = 'DIRECTORY_DEPTH_LIMIT';
    case PhpParseError = 'PHP_PARSE_ERROR';
}

<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use DOMDocument;
use DOMElement;
use ExtensionLens\Source\IndexedFile;

/** Safe XML helpers shared by Shopware metadata analyzers. */
final class ShopwareXml
{
    public static function load(IndexedFile $file, PlatformAnalysisContext $context): ?DOMDocument
    {
        $bytes = $file->sourceBytes();
        $asciiStructure = str_replace("\0", '', $bytes);
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $asciiStructure) === 1) {
            $context->addUnresolved('XML_DTD_OR_ENTITY_REJECTED', $file, 1, 'DTD and entity declarations are not processed.');

            return null;
        }
        // XML's UTF-16/32 encodings contain NUL bytes. Reject them before libxml to make the
        // declaration scan encoding-independent instead of relying on parser options.
        if (str_contains($bytes, "\0")) {
            $context->addUnresolved('UNSUPPORTED_XML_ENCODING', $file, 1, 'Only UTF-8-compatible XML snapshots are analyzed.');

            return null;
        }
        if ($bytes === '') {
            $context->addUnresolved('MALFORMED_XML', $file, 1, 'XML configuration is empty.');

            return null;
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument();
            $document->resolveExternals = false;
            $document->substituteEntities = false;
            if (!$document->loadXML($bytes, LIBXML_NONET | LIBXML_COMPACT)) {
                $errors = libxml_get_errors();
                $context->addUnresolved('MALFORMED_XML', $file, max(1, $errors[0]->line ?? 1), 'XML configuration could not be parsed.');

                return null;
            }

            return $document;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public static function childElement(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                return $child;
            }
        }

        return null;
    }

    /** @return list<DOMElement> */
    public static function childElements(DOMElement $parent, string $localName): array
    {
        $elements = [];
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                $elements[] = $child;
            }
        }

        return $elements;
    }
}

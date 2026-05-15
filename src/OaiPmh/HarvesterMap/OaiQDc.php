<?php declare(strict_types=1);

/**
 * @copyright Copyright (c) 2009-2011 Roy Rosenzweig Center for History and New Media
 * @copyright Daniel Berthereau, 2014-2026
 * @copyright Volodimir Shumeyko, 2026
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 */
namespace ZYXFixer\OaiPmh\HarvesterMap;

use OaiPmhHarvester\OaiPmh\HarvesterMap\AbstractHarvesterMap;
use SimpleXMLElement;

/**
 * Metadata format map for the required oai_dc Dublin Core format
 */
class OaiQDc extends AbstractHarvesterMap
{
    const METADATA_PREFIX = 'qdc';
    const NAMESPACE_OAI_DC = 'http://dublincore.org/schemas/xmls/qdc/2008/02/11/qualifieddc.xsd
';
    const NAMESPACE_DUBLIN_CORE = 'http://purl.org/dc/terms/';

    /**
     * Dublin Core lower case elements without prefix.
     *
     * The key is the static id in the omeka database.
     * The order is the official one, used in Omeka and oai_dc.
     *
     * @var array
     */
    const DUBLIN_CORE_ELEMENTS = [
        'title' => 'title',
        'creator' => 'creator',
        'subject' => 'subject',
        'abstract' => 'description',
        'description' => 'description',
        'publisher' => 'publisher',
        'contributor' => 'contributor',
        'issued' => 'issued',
        'type' => 'type',
        'format' => 'format',
        'identifier' => 'identifier',
        'source' => 'source',
        'language' => 'language',
        'relation' => 'relation',
        'coverage' => 'coverage',
        'rights' => 'rights',
        'isPartOf' => 'isPartOf',
        'hasFormat' => 'hasFormat',
    ];

    protected function mapRecordSingle(SimpleXMLElement $record, array $resource): array
    {
        $metadata = $record
            ->metadata
            ->children(self::NAMESPACE_OAI_DC)
            ->children(self::NAMESPACE_DUBLIN_CORE);

        foreach (self::DUBLIN_CORE_ELEMENTS as $srcName => $localName) {
            // The first check avoids an xml issue "Node no longer exists".
            if (strlen((string) $srcName) && isset($metadata->$srcName)) {
                $resource["dcterms:$localName"] = $this->extractValues($metadata, "dcterms:$srcName");
            }
        }
        return $resource;
    }
}

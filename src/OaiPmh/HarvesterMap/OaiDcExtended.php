<?php declare(strict_types=1);

/**
 * @copyright Copyright (c) 2009-2011 Roy Rosenzweig Center for History and New Media
 * @copyright Daniel Berthereau, 2014-2026
 * @copyright Volodimir Shumeyko, 2026
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 */
namespace ZYXFixer\OaiPmh\HarvesterMap;

use ZYXFixer\OaiPmh\HarvesterMap\AbstractHarvesterMap;
use SimpleXMLElement;

/**
 * Metadata format map for the required oai_dc Dublin Core format
 */
class OaiDcExtended extends AbstractHarvesterMap
{

    protected $harvester_map_name = 'oai_dc_extended';
    const METADATA_PREFIX = 'oai_dc_extended';
    const NAMESPACE_OAI_DC = 'http://www.openarchives.org/OAI/2.0/oai_dc/';
    const NAMESPACE_DUBLIN_CORE = 'http://purl.org/dc/elements/1.1/';

    /**
     * Dublin Core lower case elements without prefix.
     *
     * The key is the static id in the omeka database.
     * The order is the official one, used in Omeka and oai_dc.
     *
     * @var array
     */
    const DUBLIN_CORE_ELEMENTS = [
        1 => 'title',
        2 => 'creator',
        3 => 'subject',
        4 => 'description',
        5 => 'publisher',
        6 => 'contributor',
        7 => 'date',
        8 => 'type',
        9 => 'format',
        10 => 'identifier',
        11 => 'source',
        12 => 'language',
        13 => 'relation',
        14 => 'coverage',
        15 => 'rights',
    ];

    protected $properties_default_locale;

    protected function mapRecordSingle(SimpleXMLElement $record, array $resource): array
    {

        $siteIDs = $this->getConf($this->harvester_map_name, 'add_site_ids');
        if ($siteIDs) {
            $resource['o:site'] = $siteIDs;
        }
        $resourceTemplateID = $this->getConf($this->harvester_map_name, 'resource_template');
        if ($resourceTemplateID) {
            $resource['o:resource_template'] = ['o:id' => $resourceTemplateID];
        }
        $resourceClassID = $this->getConf($this->harvester_map_name, 'resource_class');
        if ($resourceClassID) {
            $resource['o:resource_class'] = ['o:id' => $resourceClassID];
        }

        $metadata = $record
            ->metadata
            ->children(self::NAMESPACE_OAI_DC)
            ->children(self::NAMESPACE_DUBLIN_CORE);

        $ItemSets = [];
        $parentID = $this->getOption('o:item_set');
        if(!empty($parentID)){
            if(is_array($parentID)){
                $ItemSets[] = current($parentID);
            }else{
                $ItemSets[] = ['o:id' => $parentID];
            }            
        }
        $addItemSetsIDs = $this->getConf($this->harvester_map_name, 'add_item_sets_ids');
        if(!empty($addItemSetsIDs)){
            foreach($addItemSetsIDs as $ItemSetsID){
                $ItemSets[] = ['o:id' => $ItemSetsID];
            }
        }
        $Medias = [];
        
        $this->properties_default_locale = $this->getConf($this->harvester_map_name, 'default_locale');
        $this->getDefaultLocaleFrom($metadata);     

        foreach (self::DUBLIN_CORE_ELEMENTS as $localName) {
            // The first check avoids an xml issue "Node no longer exists".
            if (strlen((string) $localName) && isset($metadata->$localName)) {
                $curterm = "dcterms:$localName";
                $values = $this->extractValues($metadata, "dcterms:$localName");
                if(!empty($values['isItemSets'])){
                    $ItemSets = array_merge($ItemSets, $values['isItemSets']);
                    unset($values['isItemSets']);
                }
                if(!empty($values['isMedia'])){
                    $Medias = array_merge($Medias, $values['isMedia']);
                    unset($values['isMedia']);
                }
                $resource[$curterm] = $values;
            }
        }

        // $ItemSets = $this->addItemSets($resource, $ItemSets);

        $resource['o:item_set'] = $ItemSets;
        $resource['o:media'] = $Medias;

        $resource = $this->addPoperties($resource);

        // file_put_contents(OMEKA_PATH.'/logs/debug.log', print_r($resource, true)."\r\n", FILE_APPEND);

        return $resource;
    }


    /**
     * @param \SimpleXMLElement $metadata Filtered record or sub-record.
     * @param string $term An existing term.
     * @return array Property values for he specified term.
     */
    protected function extractValues(SimpleXMLElement $metadata, string $term): array
    {
        $values = [];

        $localName = strtok($term, ':');
        $localName = strtok(':');

        // file_put_contents(OMEKA_PATH.'/logs/debug.log', $term."\r\n", FILE_APPEND);

        // The first check avoids an xml issue "Node no longer exists".
        if (!strlen((string) $localName) || !isset($metadata->$localName)) {
            return [];
        }

        $propertyId = $this->getPropertyIds()[$term];

        $defaultValue = [
            'type' => null,
            'property_id' => $propertyId,
            'is_public' => true,
        ];

        $adjustment = $this->getConf($this->harvester_map_name, 'adjustment_poperties');

        $idValue = 0;
        $isItemSets = [];
        foreach ($metadata->$localName as $xmlValue) {
            $text = trim((string) $xmlValue);
            if (!mb_strlen($text)) {
                continue;
            }

            // Extract xsi type if any.
            $attributesXsi = iterator_to_array($xmlValue->attributes('xsi', true));

            $attributes = iterator_to_array($xmlValue->attributes());
            $scheme = False;
            if(!empty($attributes['scheme'])){
                $scheme = current($attributes['scheme']);
            }

            // $candidateProperty = isset($attributesXsi['type']) && !empty($attributesXsi['type']) ? trim((string) $attributesXsi['type']) : null;
            // file_put_contents(OMEKA_PATH.'/logs/debug.log', $candidateProperty."\r\n", FILE_APPEND);
            if(!empty($scheme) && stripos($scheme, 'dcterms:') !== false){
                if(!empty($this->getPropertyIds()[$scheme])){
                    $defaultValue['property_id'] = $this->getPropertyIds()[$scheme];
                }
                // $term = $values['@term'] = $scheme;
                $term = $scheme;
            }

            $text = $this->adjustValue($text, $term, $adjustment);

            $type = isset($attributesXsi['type']) && !empty($attributesXsi['type'])
                ? trim((string) $attributesXsi['type'])
                : null;

            $type = $type && in_array(strtolower($type), ['dcterms:uri', 'uri']) ? 'uri' : 'literal';

            // Extract xml language if any.
            $attributesXml = iterator_to_array($xmlValue->attributes('xml', true));
            $language = isset($attributesXml['lang']) && !empty((string) $attributesXml['lang'])
                ? trim((string) $attributesXml['lang'])
                : null;

            $type = $this->adjustType($type, $term, $adjustment);

            $value = $defaultValue;
            $value['@term'] = $term;
            $value['type'] = $type;

            switch ($type) {
                // The type can never be a resource for now.
                // case 'resource':

                case 'uri':
                    $label = (isset($attributesXml['title']) && strlen((string) $attributesXml['title']) ? trim((string) $attributesXml['title']) : null)
                        ?? (isset($attributesXml['label']) && strlen((string) $attributesXml['label']) ? trim((string) $attributesXml['label']) : null);
                    $value['@id'] = $text;
                    $value['o:label'] = $label;
                    $value['@language'] = $language;
                    break;

                case 'literal':
                default:
                    $value['@value'] = $text;
                    $value['@language'] = $language;
                    break;
            }

            $isItemSets = $this->isItemSets($isItemSets, $term, $value);
            $values = $this->isMedia($term, $values, $idValue, $value);
            
            if(!$this->unsetProperty($term, $type, $language)){
                continue;
            }
            $values[$idValue] = $value;
            $idValue++;
        }
        
        $values = $this->sortByDefalutLocale($values);

        $values = $this->getItemSets($values, $isItemSets);

        return $values;
    }

}

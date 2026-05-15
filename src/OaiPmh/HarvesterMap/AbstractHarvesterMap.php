<?php declare(strict_types=1);
/**
 * @copyright Copyright (c) 2009-2011 Roy Rosenzweig Center for History and New Media
 * @copyright Daniel Berthereau, 2014-2026
 * @copyright Volodimir Shumeyko, 2026
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 */
namespace ZYXFixer\OaiPmh\HarvesterMap;

use OaiPmhHarvester\OaiPmh\HarvesterMap\HarvesterMapInterface;
use Laminas\ServiceManager\ServiceLocatorInterface;
use SimpleXMLElement;

/**
 * Abstract class on which all other metadata format harvests are based.
 */
abstract class AbstractHarvesterMap implements HarvesterMapInterface
{
    /**
     * @var \Laminas\ServiceManager\ServiceLocatorInterface
     */
    protected $services;

    protected $options = [
        'o:is_public' => false,
        'o:item_sets' => [],
    ];

    protected $harvester_map_name;

    protected $properties_default_locale;

    public function setServiceLocator(ServiceLocatorInterface $services): HarvesterMapInterface
    {
        $this->services = $services;
        return $this;
    }

    public function setOptions(array $options): HarvesterMapInterface
    {
        $this->options = $options;
        return $this;
    }

    protected function getOption($key, $default = null)
    {
        return $this->options[$key] ?? $default;
    }

    public function mapRecord(SimpleXMLElement $record): array
    {
        $resource = [
            '@type' => 'o:Item',
            'o:is_public' => $this->getOption('o:is_public'),
            'o:media' => [],
            'o:item_set' => $this->getOption('o:item_set'),
        ];
        $resource = $this->mapRecordSingle($record, $resource);

        return [$resource];
    }

    protected function mapRecordSingle(SimpleXMLElement $record, array $resource): array
    {
        return $resource;
    }

    /**
     * Return whether the record is deleted
     *
     * @param SimpleXMLElement $record The record object
     * @return bool
     */
    public function isDeletedRecord(\SimpleXMLElement $record): bool
    {
        return isset($record->header->attributes()->status)
            && $record->header->attributes()->status == 'deleted';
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

        foreach ($metadata->$localName as $xmlValue) {
            $text = trim((string) $xmlValue);
            if (!mb_strlen($text)) {
                continue;
            }

            // Extract xsi type if any.
            $attributesXsi = iterator_to_array($xmlValue->attributes('xsi', true));

            $type = isset($attributesXsi['type']) && !empty($attributesXsi['type'])
                ? trim((string) $attributesXsi['type'])
                : null;

            $type = $type && in_array(strtolower($type), ['dcterms:uri', 'uri']) ? 'uri' : 'literal';

            // Extract xml language if any.
            $attributesXml = iterator_to_array($xmlValue->attributes('xml', true));
            $language = isset($attributesXml['lang']) && !empty((string) $attributesXml['lang'])
                ? trim((string) $attributesXml['lang'])
                : null;

            $value = $defaultValue;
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

            $values[] = $value;
        }

        return $values;
    }

    /**
     * Get all property ids by term.
     *
     * @return array Associative array of ids by term.
     *
     * @todo Use \Common\Stdlib\EasyMeta.
     */
    protected function getPropertyIds(): array
    {
        static $properties;

        if (isset($properties)) {
            return $properties;
        }

        $connection = $this->services->get('Omeka\Connection');
        $qb = $connection->createQueryBuilder();
        $qb
            ->select(
                'DISTINCT CONCAT(vocabulary.prefix, ":", property.local_name) AS term',
                'property.id AS id',
                // Only the two first selects are needed, but some databases
                // require "order by" or "group by" value to be in the select.
                'vocabulary.id'
            )
            ->from('property', 'property')
            ->innerJoin('property', 'vocabulary', 'vocabulary', 'property.vocabulary_id = vocabulary.id')
            ->orderBy('vocabulary.id', 'asc')
            ->addOrderBy('property.id', 'asc')
            ->addGroupBy('property.id')
        ;
        return $properties
            = array_map('intval', $connection->executeQuery($qb)->fetchAllKeyValue());
    }

    protected function getLocalNamesByIdForVocabulary(string $prefix): array
    {
        static $propertiesByVocabulary = [];

        if (isset($propertiesByVocabulary[$prefix])) {
            return $propertiesByVocabulary[$prefix];
        }

        if ($prefix === 'dc') {
            $propertiesByVocabulary[$prefix] = OaiDc::DUBLIN_CORE_ELEMENTS;
            return $propertiesByVocabulary[$prefix];
        }

        $result = [];
        foreach ($this->getPropertyIds() as $term => $id) {
            if (strtok($term, ':') === $prefix) {
                $result[$id] = strtok(':');
            }
        }

        $propertiesByVocabulary[$prefix] = $result;
        return $propertiesByVocabulary[$prefix];
    }


    protected function getApiManager()
    {
        return $this->services->get('Omeka\ApiManager');       
    }

    protected function getLogger()
    {

        return $this->services->get('Omeka\Logger');

    }

    protected function getConfigs()
    {

        return $this->services->get('Config');
        
    }

    // protected function setHarvesterMapName($name)
    // {

    //     $this->harvester_map_name = $name;
        
    // }

    protected function getConf($name = Null, $param = Null, $all = False)
    {

        $configs = $this->getConfigs();
        if(!empty($configs['oaipmh_harvester'])){
            $config = $configs['oaipmh_harvester'];
            if(!empty($name)){
                if(!empty($config[$name])){
                    if(!empty($param)){
                        if(isset($config[$name][$param])){
                            return $config[$name][$param];
                        }else{
                            return False;
                        }
                    }else{
                        return $config[$name];
                    }
                }
            }else{
                if($all){
                    return $config;
                }else{
                    return False;
                }
            }
        }

    }

    protected function ucfirst($string, $encoding = "UTF-8")
    {

        $firstChar = mb_convert_case(mb_substr($string, 0, 1, $encoding), MB_CASE_UPPER_SIMPLE, $encoding);
        $rest = mb_convert_case(mb_substr($string, 1, null, $encoding), MB_CASE_LOWER_SIMPLE, $encoding);
        return $firstChar.$rest;

    }

    protected function ucwords($string, $encoding = "UTF-8")
    {
        return mb_convert_case($string, MB_CASE_TITLE_SIMPLE, $encoding);
    }

    protected function adjustValue($text, $term, $adjustment)
    {
        if (!empty($adjustment[$term])) {
            $adjust = $adjustment[$term];
            if(!empty($adjust['ucfirst'])){
                $text = $this->ucfirst($text, $adjust['ucfirst']);    
            }elseif(in_array('ucfirst', $adjust)){
                $text = $this->ucfirst($text);
            }
            if(!empty($adjust['ucwords'])){
                $text = $this->ucwords($text, $adjust['ucwords']);    
            }elseif(in_array('ucwords', $adjust)){
                $text = $this->ucwords($text);    
            }
        }
        return $text;
    }

    protected function adjustType($type, $term, $adjustment)
    {

        if (!empty($adjustment[$term]['type'])) {
            $type = $adjustment[$term]['type'];
        }
        return $type;

    }

    protected function unsetProperty($term, $type, $language)
    {

        $config = $this->getConf($this->harvester_map_name, 'unset_poperties');
        if (!empty($config)){
            if (!empty($config['by_term']) && in_array($term, $config['by_term'])) { 
                return False;
            }
            if (!empty($config['by_type']) && in_array($type, $config['by_type'])) { 
                return False;
            }
            if (!empty($config['by_language']) && in_array($language, $config['by_language'])) { 
                return False;
            }
        }
        return True;

    }

    protected function getItemSets($values, $isItemSets = [])
    {

        if(!empty($isItemSets['query'])){
            $response = $this->getApiManager()->search('item_sets', $isItemSets['query'])->getContent();
            if(!empty($response)){
                $itemSet = current($response);
                $values['isItemSets'][]['o:id'] = $itemSet->id();
            }elseif(!empty($isItemSets['vars'])){
                // $values['isItemSets'][] = $this->itemSetData($isItemSets['vars']);
                $itemSetData = $this->itemSetData($isItemSets['vars']);
                try {          
                    $response = $this->getApiManager()->create('item_sets', $itemSetData);
                    if ($response) {
                        $values['isItemSets'][]['o:id'] = $response->getContent()->id();
                    }
                } catch (\Exception $e) {
                    $this->getLogger()->err(
                        'Fail create item set.
{data}
{msg}', // @translate
                        ['data' => $itemSetData, 'msg' => $e->getMessage()]
                    );
                }
            }
        }
        return $values;

    }


    // protected function addItemSets($resource, $ItemSets)
    // {

    //     $config = $this->getConf($this->harvester_map_name, 'add_item_sets_by');
    //     if (!empty($config['properties'])) {
    //         foreach($config['properties'] as $property){
    //             if(!empty($resource[$property])){
    
    //                 // $propertyId = $this->getPropertyIds()[$search['term']];
    //                 $ItemSets[] = $resource[$property];
    //             }
    //         }
    //         // $ItemSets[]['o:id'] = $config;
    //     }
    //     return $ItemSets;

    // }

    protected function isItemSets($isItemSets = [], $term, $value)
    {

        $config = $this->getConf($this->harvester_map_name, 'isItemSets');
        if (!empty($config['properties'][$term])) {
            $search = $config['properties'][$term];
            // $query = [];
            if(!empty($search['term'])){
                $propertyId = $this->getPropertyIds()[$search['term']];
                $isItemSets['query']['property'][] = ['join' => 'and', 'property' => $propertyId, 'type' => 'eq', 'text' => $value['@value']];
                 if(!empty($value['@language'])){
                    $isItemSets['vars'][$search['term']][$value['@language']] = $value['@value'];
                }else{
                    $isItemSets['vars'][$search['term']][] = $value['@value'];
                }
            }
            if(!empty($search['id'])){
                $isItemSets['query']['id'] = $search['id'];
            }
        }
        return $isItemSets;
    }

    protected function addPoperties($values)
    {

        $config = $this->getConf($this->harvester_map_name, 'add_poperties');
        if (!empty($config)) {
            foreach($config as $term => $value){
                // $values[$term] = $value;
                $values[$term] = $this->sortByDefalutLocale($value);
            }
            
        }
        return $values;

    }

    protected function isMedia($term, $values, $k, $v)
    {

        $config = $this->getConf($this->harvester_map_name, 'isMedia');
        if (!empty($config['properties']) && in_array($term, $config['properties'])) {
            $values['isMedia'][$k] = $this->mediaData($v, $config);
        }
        return $values;

    }

    protected function mediaData($value, $config)
    {

        if(!empty($value['@id'])){
            $media = [
                '@type' => 'o:Media',
                'o:is_public' => True,
                'o:source' => $value['@id'],
                'o:ingester' => 'url',
                'ingest_url' => $value['@id'],
            ];
            if(!empty($config['resource_template'])){
                $media['o:resource_template'] = ['o:id' => $config['resource_template']];
            }
            if(!empty($config['resource_class'])){
                $media['o:resource_class'] = ['o:id' => $config['resource_class']];
            }
            $info = pathinfo($value['@id']);
            $propertyId = $this->getPropertyIds()['dcterms:title'];
            $name = 'Document';
            if(!empty($info['filename'])){
                if(is_numeric($info['filename'])){
                    $name = 'Document-'.$info['filename'];
                }else{
                    $name = $info['filename'];
                }
            }
            $media['dcterms:title'] = [
                [
                    'type' => "literal",
                    'property_id' => $propertyId,
                    'is_public' => true,
                    '@value' =>	$name,
                    // '@language' => 'uk',
                ]
            ];
            return $media;
        }
        return [];

    }

    protected function itemSetData($value)
    {

        $config = $this->getConf($this->harvester_map_name, 'isItemSets');
        $itemSet = [
            '@type' => 'o:ItemSet',
            'o:is_public' => True,
            'o:is_open' => True,
            'o:owner' => ['o:id' => $config['owner']],
            'o:resource_template' => ['o:id' => $config['resource_template']],
        ];
        $parentID = $this->getOption('o:item_set');
        if(!empty($config['set_it_child_selected_item_set']) && !empty($parentID)){
            if(is_array($parentID)){
                $itemSet['item-sets-tree-parent-id'] = current($parentID)['o:id'];
            }else{
                $itemSet['item-sets-tree-parent-id'] = $parentID;
            }
            
        }
        foreach($value as $term => $vals){
            $propertyId = $this->getPropertyIds()[$term];
            if(!empty($config['default_locale']) && !empty($vals[$config['default_locale']])){
                $itemSet[$term][] = [
                    'type' => "literal",
                    'property_id' => $propertyId,
                    'is_public' => true,
                    '@value' =>	$vals[$config['default_locale']],
                    '@language' => $config['default_locale'],
                ];
                unset($vals[$config['default_locale']]);
            }
            if(!empty($vals)){
                foreach($vals as $k => $v){
                    $itemSet[$term][] = [
                        'type' => "literal",
                        'property_id' => $propertyId,
                        'is_public' => true,
                        '@value' =>	$v,
                        '@language' => $k,
                    ];
                }
            }
        }
        return $itemSet;

    }

    protected function getDefaultLocaleFrom(SimpleXMLElement $metadata)
    {

        $term = $this->getConf($this->harvester_map_name, 'default_locale_is');
        if(!empty($term)){
            $localName = strtok($term, ':');
            $localName = strtok(':');
            if (!strlen((string) $localName) || !isset($metadata->$localName)) {
                return;
            }
            $xmlValue = current($metadata->$localName);
            $text = trim((string) $xmlValue);
            if (mb_strlen($text)) {
                $this->properties_default_locale = $text;
            }
        }

    }

    protected function sortByDefalutLocale($values){

        if(!empty($this->properties_default_locale)){
            $rc = [];
            foreach($values as $k => $value){
                if(!empty($value['@language']) && $value['@language'] == $this->properties_default_locale){
                    $rc[] = $value;
                    unset($values[$k]);
                }
            }
            if(!empty($values)){
                foreach($values as $value){
                    $rc[] = $value;
                }
            }
            if(!empty($rc)){
                return $rc;
            }
        }
        return $values;

    }

}

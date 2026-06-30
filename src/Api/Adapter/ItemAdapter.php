<?php
namespace ZYXFixer\Api\Adapter;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\QueryBuilder;
use Omeka\Api\Adapter\AbstractResourceEntityAdapter;
use Omeka\Api\Exception;
use Omeka\Api\Request;
use Omeka\Entity\EntityInterface;
use Omeka\Stdlib\ErrorStore;

class ItemAdapter extends \Omeka\Api\Adapter\ItemAdapter
{

    public function buildQuery(QueryBuilder $qb, array $query)
    {
        parent::buildQuery($qb, $query);

        if (isset($query['item_set_id'])) {
            $itemSets = $query['item_set_id'];
            if (!is_array($itemSets)) {
                $itemSets = [$itemSets];
            }
            $itemSets = array_filter($itemSets, 'is_numeric');

            if ($itemSets) {
                $itemSetAlias = $qb->createAlias();
                $qb->innerJoin(
                    'omeka_root.itemSets',
                    $itemSetAlias, 'WITH',
                    $qb->expr()->in("$itemSetAlias.id", $qb->createNamedParameter($itemSets))
                );
            }
        }

        if (isset($query['not_item_set_id'])) {
            $itemSets = $query['not_item_set_id'];
            if (!is_array($itemSets)) {
                $itemSets = [$itemSets];
            }
            $itemSets = array_filter($itemSets, 'is_numeric');

            if ($itemSets) {
                $subItemAlias = $qb->createAlias();
                $subItemSetAlias = $qb->createAlias();
                $subQb = $this->createQueryBuilder();
                $subQb->select("$subItemAlias.id")
                    ->from('Omeka\Entity\Item', $subItemAlias)
                    ->innerJoin(
                        "$subItemAlias.itemSets",
                        $subItemSetAlias, 'WITH',
                        $qb->expr()->in("$subItemSetAlias.id", $qb->createNamedParameter($itemSets))
                    );
                $qb->andWhere($qb->expr()->notIn("omeka_root.id", $subQb->getDQL()));
            }
        }

        if (isset($query['site_id']) && is_numeric($query['site_id'])) {

            if (isset($query['site_attachments_only']) && $query['site_attachments_only']) {

                $siteAlias = $qb->createAlias();
                $qb->innerJoin(
                    'omeka_root.sites', $siteAlias, 'WITH', $qb->expr()->eq(
                        "$siteAlias.id",
                        $qb->createNamedParameter($query['site_id'])
                    )
                );
            }
        } elseif (isset($query['in_sites']) && (is_numeric($query['in_sites']) || is_bool($query['in_sites']))) {
            $siteAlias = $qb->createAlias();
            if ($query['in_sites']) {
                $qb->innerJoin('omeka_root.sites', $siteAlias);
            } else {
                $qb->leftJoin('omeka_root.sites', $siteAlias);
                $qb->andWhere($qb->expr()->isNull($siteAlias));
            }
        }

        if (isset($query['has_media']) && (is_numeric($query['has_media']) || is_bool($query['has_media']))) {
            $mediaAlias = $qb->createAlias();
            if ($query['has_media']) {
                $qb->innerJoin('omeka_root.media', $mediaAlias);
            } else {
                $qb->leftJoin('omeka_root.media', $mediaAlias);
                $qb->andWhere($qb->expr()->isNull($mediaAlias));
            }
        }
    }

}

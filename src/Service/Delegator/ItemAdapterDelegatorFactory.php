<?php
namespace ZYXFixer\Service\Delegator;

use Interop\Container\ContainerInterface;
use Omeka\I18n\Translator;
use Laminas\I18n\Translator\Loader;
use ZYXFixer\Api\Adapter\ItemAdapter;
use Laminas\ServiceManager\Factory\DelegatorFactoryInterface;

class ItemAdapterDelegatorFactory implements DelegatorFactoryInterface
{
    public function __invoke(ContainerInterface $container, $name,
        callable $callback, ?array $options = null
    ) {

        return new ItemAdapter();
    }
}

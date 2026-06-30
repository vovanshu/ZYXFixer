<?php declare(strict_types=1);

namespace ZYXFixer;

// include_once __DIR__. '/src/Api/Adapter/ItemAdapter.php';
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\EventManager\Event;
// use Laminas\Mvc\Controller\AbstractController;
// use Laminas\View\Renderer\PhpRenderer;
// use Laminas\ModuleManager\ModuleManager;
use Laminas\Mvc\MvcEvent;
// use Laminas\Permissions\Acl\Assertion\AssertionAggregate;
use Omeka\Module\AbstractModule;
// use Omeka\Entity\Job;

class Module extends AbstractModule
{

    // const NAMESPACE = __NAMESPACE__;

    public function getConfig()
    {
        return include __DIR__.'/config/module.config.php';
    }

    public function onBootstrap(MvcEvent $event): void
    {

        parent::onBootstrap($event);
        $this->addDefAclRules();

    }


    /**
     * Add ACL rules for this module.
     */

     protected function addDefAclRules()
     {

        $acl = $this->getServiceLocator()->get('Omeka\Acl');
        
        $configs = $this->getConfigs();

        if(!empty($configs['api_adapters']['invokables']['itemsFixed']) && $configs['api_adapters']['invokables']['itemsFixed'] == 'ZYXFixer\Api\Adapter\ItemAdapter'){
            $acl->allow(
                null,
                [
                    'ZYXFixer\Api\Adapter\ItemAdapter'
                ]
            );
        }

        // $acl
        //     ->allow(
        //         [
        //             \Omeka\Permissions\Acl::ROLE_GLOBAL_ADMIN,
        //             \Omeka\Permissions\Acl::ROLE_SITE_ADMIN
        //         ],
        //         [
        //             'Omeka\Controller\Admin\Vocabulary',
        //             'Omeka\Controller\Admin\Property',
        //             'Omeka\Controller\Admin\ResourceClass',
        //         ],
        //         [
        //             'browse', 'show-details', 'properties', 'classes', 'add', 'edit', 'delete', 'delete-confirm'
        //         ]
        //     );

    }

    public function install(ServiceLocatorInterface $services)
    {
    }

    public function uninstall(ServiceLocatorInterface $services)
    {
    }

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {

        $sharedEventManager->attach(
            'Omeka\Api\Adapter\UserAdapter',
            'api.search.query',
            [$this, 'fixUserSearchQuery'],
            -1000
        );

        $sharedEventManager->attach(
            'Omeka\Api\Adapter\ItemAdapter',
            'api.hydrate.pre',
            [$this, 'fixOnHydrateItems']
        );

        $sharedEventManager->attach(
            '*',
            'view.layout',
            [$this, 'fixViewLayout'],
            -1111
        );

        $sharedEventManager->attach(
            \Omeka\Form\SettingForm::class,
            'form.add_input_filters',
            [$this, 'fixSettingsFilters'],
            -1111
        );

        $sharedEventManager->attach(
            \Omeka\Api\Representation\ValueRepresentation::class,
            'rep.value.html',
            [$this, 'handleRepresentationValueHtml'],
            -1000
        );

    }

    public function fixUserSearchQuery(Event $event)
    {

        if($this->getConf('fixing-user-searchs-query')){
            $ADMIN = False;
            $routeMatch = $this->getServiceLocator()->get('Application')->getMvcEvent()->getRouteMatch();
            if(!empty($routeMatch) && is_object($routeMatch) && method_exists($routeMatch, 'getParam')){
                // $controller = $routeMatch->getParam('__CONTROLLER__');
                $ADMIN = $routeMatch->getParam('__ADMIN__');
            }
            if($ADMIN){
                $qb = $event->getParam('queryBuilder');
                $request = $event->getParam('request');
                $query = $request->getContent();
                $entityAlias = $qb->getRootAlias();
                if (!empty($query['email'])) {
                    $qb->orWhere($qb->expr()->like($entityAlias . '.email', $qb->createNamedParameter($query['email'])));
                }
                if (!empty($query['name'])) {
                    $qb->orWhere($qb->expr()->like($entityAlias . '.name', $qb->createNamedParameter($query['name'])));
                }
            }
        }

    }

    public function fixOnHydrateItems(Event $event)
    {

        if($this->getConf('fixing-owner-media-onupdate-item')){
            $request = $event->getParam('request');
            $entity = $event->getParam('entity');
            $data = $request->getContent();
            if(!empty($data['o:owner']['o:id'])){
                $owner_id = $data['o:owner']['o:id'];
                foreach ($entity->getMedia() as $media) {
                    if($media->getOwner()->getId() !== $owner_id){
                        $this->setOwnerMedia($media->getId(), $owner_id);
                    }
                }
            }
        }

    }

    private function setOwnerMedia($media_id, $owner_id)
    {

        $connection = $this->getServiceLocator()->get('Omeka\Connection');
        $connection->executeQuery('UPDATE `resource` SET `owner_id` = '.$owner_id.' WHERE `id` = '.$media_id.';');

    }

    public function fixViewLayout(Event $event): void
    {

        if($this->getConf('fixing-stylesheet')){
            $view = $event->getTarget();
            $params = $view->params()->fromRoute();

            $controller = False;
            $action = False;

            if(!empty($params['__CONTROLLER__'])){
                $controller = $params['__CONTROLLER__'];
            }elseif(!empty($params['controller'])){
                $controller = $params['controller'];
            }
            if(!empty($params['action'])){
                $action = $params['action'];
            }

            if(!empty($params['__ADMIN__'])){

                if(in_array($controller, ['item', 'item-set']) && in_array($action, ['add', 'edit'])){
                    $view->headLink()->appendStylesheet($view->assetUrl('css/fixing-stylesheet.css', 'ZYXFixer'));
                }

            }
        }

    }

    public function fixSettingsFilters(Event $event): void
    {

        $inputFilter = $event->getParam('inputFilter');

        // $inputFilter->get('editing')->add([
        //     'name' => 'easyadmin_quick_template',
        //     'required' => false,
        //     'allow_empty' => true,
        // ]);
                    
        $inputFilter->add([
            'name' => 'easyadmin_quick_template',
            'required' => false,
            'allow_empty' => true,
        ]);

    }

    private function getConf($name)
    {

        $configs = $this->getConfigs();
        if(!empty($configs['ZYXFixer'])){
            $config = $configs['ZYXFixer'];
            if(isset($config[$name])){
                return $config[$name];
            }            
        }
        return False;

    }

    private function getConfigs()
    {

        return $this->getServiceLocator()->get('Config');

    }

    /**
     * Convert selected property values to its title.
     *
     * @todo Factorize handleRepresentationValueHtml().
     *
     * Compatible with the converted value to a link of the following modules:
     * 
     * Advanced Resource Template 3.4.43
     * Metadata Browse 1.6.0
     * 
     */
    public function handleRepresentationValueHtml(Event $event): void
    {

        $services = $this->getServiceLocator();
        $status = $services->get('Omeka\Status');
        $apiManager = $services->get('Omeka\ApiManager');
        $isSite = $status->isSiteRequest();
        $isAdmin = $status->isAdminRequest();
        if (!$isSite && !$isAdmin) {
            return;
        }
        $value = $event->getTarget();
        $type = $value->type();
        if(!empty($type) && stripos($type, 'customvocab') !== False){
            $rc = explode(':', $type);
            if(!empty($rc[1])){
                $customvocabID = $rc[1];
                $response = $apiManager->read('custom_vocabs', $customvocabID);
                if(!empty($response)){
                    $listValues = $response->getContent()->listValues();
                    $val = (string) $value->value();
                    if(!empty($listValues) && !empty($val) && !empty($listValues[$val])){
                        $html = $event->getParam('html');
                        if(stripos($html, '</a>') !== False){
                            $need[] = '/(>.+<\/a>)/i';
                            $replace[] = '>'.$listValues[$val].'</a>';
                        }else{
                            $need[] = '/'.$val.'/i';
                            $replace[] = $listValues[$val];
                        }
                        $html = preg_replace($need, $replace, $html);
                        $event->setParam('html', $html);
                    }
                }
            }
        }       
    }

}

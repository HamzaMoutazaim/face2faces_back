<?php

namespace App\Serializer;

use ApiPlatform\Core\Serializer\SerializerContextBuilderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class AdminContextBuilder implements SerializerContextBuilderInterface
{
    private $decorated;
    private $authorizationChecker;

    public function __construct(SerializerContextBuilderInterface $decorated, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->decorated = $decorated;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function createFromRequest(Request $request, bool $normalization, ?array $extractedAttributes = null): array
    {
        $context = $this->decorated->createFromRequest($request, $normalization, $extractedAttributes);
        if (!$this->authorizationChecker->isGranted('ROLE_ADMIN')) {
            return $context;
        }
        $resourceClass = $context['resource_class'] ?? null;
        $method = $request->getMethod();
        $class = str_replace("App\Entity\\", '', $resourceClass);
        $class = strtolower($class);

        $group = null;
        switch ($method) {
            case 'GET':
                    if ('api_platform.action.get_collection' == $request->attributes->get('_controller')) :
                        $group = $class.'AdminMiniRead';
                    else :
                        $group = $class.'AdminRead';
                    endif;
                break;
            case 'POST':
                $group = $class.'AdminWrite';
                break;
            case 'PUT':
                $group = $class.'AdminUpdate';
                break;
        }

        if (isset($context['groups'])) {
            $context = $this->buildContextAdmin($group, $context);
        }

        return $context;
    }

    private function buildContextAdmin($group, $context)
    {
        $groups = $this->getListGroups($group);
        foreach ($groups as $value) {
            $context['groups'][] = $value;
        }
        /*echo $group;
        echo var_dump($context);
        die();*/
        return $context;
    }

    private function getListGroups($group)
    {
        $groups = [];
        $groups['messageAdminMiniRead'] = ['messageAdminMiniRead', 'messageMiniRead', 'projectMiniRead'];
        $groups['messageAdminRead'] = ['messageAdminRead', 'messageRead', 'projectMiniRead'];
        $groups['messageAdminUpdate'] = ['messageAdminUpdate', 'messageWrite', 'questionWrite', 'copyWrite', 'tagWrite', 'filegenericWrite'];
        $groups['messageAdminWrite'] = ['messageAdminWrite', 'messageWrite', 'commentWrite', 'answerWrite', 'questionWrite'];
        $groups['copyAdminMiniRead'] = ['copyAdminMiniRead', 'messageMiniRead'];
        $groups['copyAdminUpdate'] = ['copyAdminUpdate', 'copyUpdate'];
        $groups['configurationAdminMiniRead'] = ['configurationAdminMiniRead', 'userMiniRead'];
        $groups['configurationAdminWrite'] = ['configurationAdminWrite', 'configurationWrite'];
        $groups['configurationAdminUpdate'] = ['configurationAdminUpdate', 'configurationUpdate'];
        $groups['filegenericAdminMiniRead'] = ['filegenericAdminMiniRead', 'userMiniRead', 'messageMiniRead', 'messageAdminMiniRead', 'projectMiniRead'];
        $groups['filegenericAdminRead'] = ['filegenericAdminRead', 'filegenericRead', 'userMiniRead', 'messageMiniRead', 'messageAdminMiniRead', 'projectMiniRead'];
        $groups['filegenericAdminUpdate'] = ['filegenericAdminUpdate', 'filegenericUpdate'];
        $groups['filegenericAdminWrite'] = ['filegenericAdminWrite', 'filegenericWrite'];
        $groups['quickanswerAdminMiniRead'] = ['quickanswerAdminMiniRead', 'userMiniRead'];
        $groups['quickanswerAdminRead'] = ['quickanswerAdminRead', 'userMiniRead'];
        $groups['quickanswerAdminWrite'] = ['quickanswerAdminWrite'];
        $groups['quickanswerAdminUpdate'] = ['quickanswerAdminUpdate'];
        $groups['recallAdminMiniRead'] = ['recallAdminMiniRead', 'messageMiniRead', 'projectMiniRead', 'messageAdminMiniRead', 'projectMiniRead'];
        $groups['recallAdminRead'] = ['recallAdminRead', 'messageMiniRead', 'projectMiniRead', 'messageAdminMiniRead'];
        $groups['recallAdminWrite'] = ['recallAdminWrite'];
        $groups['userAdminMiniRead'] = ['userAdminMiniRead'];
        $groups['userAdminRead'] = ['userAdminRead', 'userRead'];
        $groups['userAdminUpdate'] = ['userAdminUpdate', 'userUpdate'];
        $groups['tagAdminMiniRead'] = ['tagAdminMiniRead', 'projectMiniRead'];
        $groups['tagAdminUpdate'] = ['tagAdminUpdate'];
        $groups['userprojectAdminMiniRead'] = ['userProjectAdminMiniRead', 'userProjectMiniRead', 'userMiniRead', 'userAdminMiniRead'];
        $groups['userprojectAdminUpdate'] = ['userProjectAdminUpdate'];
        $groups['userprojectAdminWrite'] = ['userProjectAdminWrite'];
        $groups['projectAdminUpdate'] = ['projectAdminUpdate', 'projectUpdate'];
        $groups['projectAdminWrite'] = ['projectAdminWrite', 'projectWrite'];

        if (isset($groups[$group])) {
            return $groups[$group];
        } else {
            return [];
        }
    }
}
